<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Access\CreditService;
use App\Services\Access\EntitlementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class AdminDashboard extends Component
{
    public string $search = '';

    public function adjustCredits(int $userId, int $delta): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        $target = User::findOrFail($userId);
        $newBalance = max(0, $target->ai_credits_balance + $delta);
        $target->forceFill(['ai_credits_balance' => $newBalance])->save();

        AdminAuditLog::record($admin, 'admin_adjust_credits', 'owner_unlimited', [
            'target_user_id' => $target->id,
            'delta' => $delta,
            'new_balance' => $newBalance,
        ]);

        session()->flash('success', "تم تحديث رصيد {$target->name} إلى {$newBalance} نقطة.");
    }

    public function enterOwnerUnlimitedMode(): void
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        app(EntitlementService::class)->exitSimulation($admin);
        session()->flash('success', 'أنت الآن في وضع المالك غير المحدود (Owner Unlimited Mode).');
    }

    public function render()
    {
        $admin = auth()->user();
        abort_unless($admin?->is_admin, 403);

        $sandboxIds = User::where('email', 'sandbox-test@eyes.local')->pluck('id');
        $totalUsers = User::whereNotIn('id', $sandboxIds)->count();
        $activeSubs = Subscription::with('plan')
            ->where('status', 'active')
            ->whereNotIn('user_id', $sandboxIds)
            ->get();
        $mrrEgp = (float) $activeSubs->sum(fn ($s) => $s->plan?->price_egp ?? 0);
        $paidRevenueEgp = (float) Payment::where('status', 'paid')
            ->whereNotIn('user_id', $sandboxIds)
            ->sum('amount_egp');
        $spendStats = app(CreditService::class)->getOperationalSpendStats();
        $apiCostEgp = (float) ($spendStats['total_egp'] ?? 0);
        $grossMarginPct = $paidRevenueEgp > 0 ? round((($paidRevenueEgp - $apiCostEgp) / $paidRevenueEgp) * 100, 1) : 100.0;

        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        $usersQuery = User::query()->latest();
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $usersQuery->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        return view('livewire.admin.admin-dashboard', [
            'isUnlimited' => app(EntitlementService::class)->isOwnerUnlimited($admin),
            'totalUsers' => $totalUsers,
            'activeSubsCount' => $activeSubs->count(),
            'mrrEgp' => $mrrEgp,
            'paidRevenueEgp' => $paidRevenueEgp,
            'spendStats' => $spendStats,
            'grossMarginPct' => $grossMarginPct,
            'pendingJobs' => $pendingJobs,
            'failedJobs' => $failedJobs,
            'users' => $usersQuery->take(20)->get(),
            'recentPayments' => Payment::with(['user', 'plan'])->latest()->take(10)->get(),
            'auditLogs' => AdminAuditLog::with('user')->latest()->take(10)->get(),
        ])->layout('layouts.app', ['title' => 'لوحة الإدارة المركزية — Super Admin']);
    }
}
