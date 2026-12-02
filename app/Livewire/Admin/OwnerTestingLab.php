<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\Gateway;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use App\Services\Access\CreditService;
use App\Services\Access\EntitlementService;
use App\Services\Billing\SaasBillingService;
use App\Services\Payment\PaymobService;
use Illuminate\Support\Str;
use Livewire\Component;

class OwnerTestingLab extends Component
{
    public string $selectedPlanSlug = 'pro';

    public bool $simulateExpired = false;

    public bool $simulateZeroCredits = false;

    public string $sandboxGateway = 'fawaterak';

    public string $sandboxOutcome = 'success';

    public float $dailySpendAlertUsd = 10.00;

    public ?string $sandboxMessage = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);

        $this->dailySpendAlertUsd = (float) Setting::get('ai_daily_spend_alert_usd', 10.00);

        $sim = app(EntitlementService::class)->getSimulationState(auth()->user());
        if ($sim) {
            $this->selectedPlanSlug = $sim['plan_slug'] ?? 'pro';
            $this->simulateExpired = (bool) ($sim['expired'] ?? false);
            $this->simulateZeroCredits = (bool) ($sim['zero_credits'] ?? false);
        }
    }

    public function enterCustomerSimulation(): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        app(EntitlementService::class)->startSimulation(
            $admin,
            $this->selectedPlanSlug,
            $this->simulateExpired,
            $this->simulateZeroCredits
        );

        session()->flash('success', "تم تفعيل وضع محاكاة العميل للباقة ({$this->selectedPlanSlug}) بشكل معزول.");
    }

    public function switchToOwnerUnlimited(): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        app(EntitlementService::class)->exitSimulation($admin);
        session()->flash('success', 'تمت العودة إلى وضع المالك غير المحدود (Owner Unlimited Mode).');
    }

    public function runSandboxPaymentTest(): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        $plan = Plan::where('slug', $this->selectedPlanSlug)->first()
            ?? Plan::first()
            ?? Plan::create([
                'name' => 'Sandbox Pro',
                'slug' => 'sandbox-pro',
                'price_egp' => 799,
                'ai_credits_limit' => 200,
            ]);

        // Isolated sandbox test user — never touches real customer records
        $sandboxUser = User::firstOrCreate(
            ['email' => 'sandbox-test@eyes.local'],
            [
                'name' => 'Sandbox Test Customer',
                'password' => bcrypt(Str::random(24)),
            ]
        );
        // Distinguish Real Provider Sandbox vs Local Payment Simulation
        $hasGatewayCreds = Gateway::where('type', 'payment')
            ->where('driver', $this->sandboxGateway)
            ->where('is_active', true)
            ->exists();

        if (! $hasGatewayCreds) {
            AdminAuditLog::record($admin, 'real_sandbox_blocked', 'owner_unlimited', [
                'gateway' => $this->sandboxGateway,
                'status' => 'BLOCKED',
                'reason' => 'No live/sandbox gateway credentials configured.',
            ]);
        }

        // Isolated Local Payment Simulation (explicitly labeled as local simulation, never verified provider)
        // Even if Gateway credentials exist in DB, a local DB record is NEVER a Real Sandbox transaction.
        $beforeCredits = $sandboxUser->ai_credits_balance;
        $gatewayRef = 'LOCAL-SIM-'.Str::upper(Str::random(8));
        $realSandboxStatus = $hasGatewayCreds ? 'NOT_EXECUTED_LOCAL_SIM_ONLY' : 'BLOCKED';

        $payment = Payment::create([
            'user_id' => $sandboxUser->id,
            'plan_id' => $plan->id,
            'gateway' => $this->sandboxGateway,
            'gateway_ref' => $gatewayRef,
            'amount_egp' => $plan->price_egp,
            'status' => 'pending',
            'meta' => ['simulation_type' => 'local_simulation'],
        ]);

        if ($this->sandboxOutcome === 'success') {
            PaymobService::fulfillSubscription($payment);
            $invoice = (new SaasBillingService)->issueInvoice($payment->fresh());
            $afterCredits = $sandboxUser->fresh()->ai_credits_balance;

            $refunded = (new SaasBillingService)->refundPayment($payment->fresh());
            $finalCredits = $sandboxUser->fresh()->ai_credits_balance;

            $modeLabel = $hasGatewayCreds
                ? 'محاكاة محلية (Local Simulation — ليست معاملة بوابة فعلية | Real Sandbox: غير منفذ)'
                : 'محاكاة محلية (Local Simulation — ليست معاملة بوابة فعلية | Real Sandbox: BLOCKED لعدم توفر مفاتيح البوابة)';

            AdminAuditLog::record($admin, 'sandbox_payment_simulation', $admin->isSimulatingCustomer() ? 'customer_simulation' : 'owner_unlimited', [
                'gateway' => $this->sandboxGateway,
                'simulation_type' => 'local_simulation',
                'real_sandbox_status' => $realSandboxStatus,
                'payment_id' => $payment->id,
                'invoice_number' => $invoice->invoice_number,
                'credits_before' => $beforeCredits,
                'credits_after_fulfill' => $afterCredits,
                'credits_after_refund' => $finalCredits,
                'refund_status' => $refunded->status,
            ]);

            $this->sandboxMessage = "✓ [{$modeLabel}] عبر {$this->sandboxGateway}: تفعيل + شحن ({$beforeCredits}→{$afterCredits}) + فاتورة ({$invoice->invoice_number}) + استرداد كامل ({$finalCredits}).";
        } else {
            $payment->update(['status' => 'failed']);
            AdminAuditLog::record($admin, 'sandbox_payment_simulation', $admin->isSimulatingCustomer() ? 'customer_simulation' : 'owner_unlimited', [
                'gateway' => $this->sandboxGateway,
                'simulation_type' => 'local_simulation',
                'real_sandbox_status' => $realSandboxStatus,
                'outcome' => 'failed_verified',
                'payment_id' => $payment->id,
                'credits_unchanged' => $sandboxUser->fresh()->ai_credits_balance,
            ]);

            $this->sandboxMessage = "✕ محاكاة محلية لفشل الدفع عبر {$this->sandboxGateway}: بقي الرصيد {$sandboxUser->fresh()->ai_credits_balance} ولم يُفعّل الاشتراك.";
        }
    }

    public function saveSpendThreshold(): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        $this->validate([
            'dailySpendAlertUsd' => 'required|numeric|min:0|max:10000',
        ]);

        Setting::set('ai_daily_spend_alert_usd', (string) $this->dailySpendAlertUsd);
        AdminAuditLog::record($admin, 'update_ai_spend_threshold', 'owner_unlimited', [
            'daily_spend_alert_usd' => $this->dailySpendAlertUsd,
        ]);

        session()->flash('success', 'تم حفظ حد التنبيه التشغيلي اليومي لتكاليف الـ AI.');
    }

    public function render()
    {
        $admin = auth()->user();
        $entitlements = app(EntitlementService::class);
        $spendStats = app(CreditService::class)->getOperationalSpendStats();

        return view('livewire.admin.owner-testing-lab', [
            'plans' => Plan::orderBy('price_egp')->get(),
            'isUnlimited' => $entitlements->isOwnerUnlimited($admin),
            'simulation' => $entitlements->getSimulationState($admin),
            'spendStats' => $spendStats,
            'recentLogs' => AdminAuditLog::with('user')->latest()->take(12)->get(),
        ])->layout('layouts.app', ['title' => 'Owner Testing Lab — مختبر المالك']);
    }
}
