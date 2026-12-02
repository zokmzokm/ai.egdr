<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\Access\CreditService;
use App\Services\Access\EntitlementService;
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

        $plan = Plan::where('slug', $this->selectedPlanSlug)->first();
        $amount = $plan?->price_egp ?? 0;

        AdminAuditLog::record($admin, 'sandbox_payment_simulation', $admin->isSimulatingCustomer() ? 'customer_simulation' : 'owner_unlimited', [
            'gateway' => $this->sandboxGateway,
            'outcome' => $this->sandboxOutcome,
            'plan_slug' => $this->selectedPlanSlug,
            'amount_egp' => $amount,
            'isolated' => true,
        ]);

        if ($this->sandboxOutcome === 'success') {
            $this->sandboxMessage = "✓ محاكاة دفع ناجحة عبر {$this->sandboxGateway} (Sandbox) بقيمة {$amount} ج.م — لم يتم خصم أي أموال حقيقية.";
        } else {
            $this->sandboxMessage = "✕ محاكاة فشل دفع عبر {$this->sandboxGateway} (Sandbox) — تم رفض التفعيل كما هو متوقع.";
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
