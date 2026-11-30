<?php

namespace App\Livewire\Billing;

use App\Models\Payment;
use App\Models\Plan;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\InstaPayService;
use App\Services\Payment\PaymobService;
use Livewire\Component;

class PricingPlans extends Component
{
    public ?int $selectedPlanId = null;

    public string $paymentMethod = 'fawaterak'; // fawaterak, card, wallet, instapay

    // InstaPay form fields
    public string $senderName = '';

    public string $transferRef = '';

    public string $notes = '';

    public bool $showCheckoutModal = false;

    public bool $isSubmitted = false;

    public function mount()
    {
        Plan::seedDefaultPlans();
    }

    public function selectPlan(int $planId)
    {
        $this->selectedPlanId = $planId;
        if (! auth()->check()) {
            return redirect()->route('register', ['plan' => $planId]);
        }
        $this->showCheckoutModal = true;
        $this->isSubmitted = false;
    }

    public function checkout()
    {
        $this->validate([
            'selectedPlanId' => 'required|exists:plans,id',
            'paymentMethod' => 'required|in:fawaterak,card,wallet,instapay',
        ]);

        $plan = Plan::findOrFail($this->selectedPlanId);
        $user = auth()->user();

        if ($this->paymentMethod === 'fawaterak') {
            $fawaterak = new FawaterakService;
            $checkout = $fawaterak->initiatePayment($plan->price_egp, [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: '01000000000',
            ], [
                'plan_name' => $plan->name,
                'plan_id' => $plan->id,
            ]);

            Payment::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'gateway' => 'fawaterak',
                'gateway_ref' => $checkout['gateway_ref'] ?? null,
                'amount_egp' => $plan->price_egp,
                'type' => 'subscription',
                'status' => 'pending',
                'meta' => [
                    'invoice_key' => $checkout['invoice_key'] ?? null,
                ],
            ]);

            return redirect()->away($checkout['redirect_url']);
        }

        if ($this->paymentMethod === 'instapay') {
            $this->validate([
                'senderName' => 'required|string|min:3',
                'transferRef' => 'required|string|min:4',
            ]);

            $instaService = new InstaPayService;
            $instaService->submitReceipt($user, $plan, [
                'sender_name' => $this->senderName,
                'transfer_ref' => $this->transferRef,
                'notes' => $this->notes,
            ]);

            $this->isSubmitted = true;
            session()->flash('success', 'تم استلام بيانات تحويل InstaPay بنجاح! سيتم تفعيل باقتك فور مراجعة الإيصال.');

            return;
        }

        // Paymob card or mobile wallet
        $paymob = new PaymobService;
        $checkout = $paymob->initiatePayment($plan->price_egp, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?: '01000000000',
        ], [
            'method' => $this->paymentMethod,
        ]);

        // Create pending payment
        Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'paymob',
            'gateway_ref' => $checkout['gateway_ref'] ?? null,
            'amount_egp' => $plan->price_egp,
            'type' => 'subscription',
            'status' => 'pending',
        ]);

        return redirect()->away($checkout['redirect_url']);
    }

    public function render()
    {
        $plans = Plan::where('is_active', true)->orderBy('sort')->get();
        $selectedPlan = $this->selectedPlanId ? Plan::find($this->selectedPlanId) : null;

        return view('livewire.billing.pricing-plans', [
            'plans' => $plans,
            'selectedPlan' => $selectedPlan,
        ])->layout('layouts.app', ['title' => 'باقات الاشتراك والأسعار']);
    }
}
