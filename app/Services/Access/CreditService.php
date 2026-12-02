<?php

namespace App\Services\Access;

use App\Models\AiCall;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreditService
{
    public function __construct(
        protected EntitlementService $entitlements = new EntitlementService
    ) {}

    public function hasCredits(?User $user, int $amount = 1): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->entitlements->isOwnerUnlimited($user)) {
            return true;
        }

        $sim = $this->entitlements->getSimulationState($user);
        if ($sim) {
            if (! empty($sim['expired']) || ! empty($sim['zero_credits'])) {
                return false;
            }

            return ((int) ($sim['simulated_credits'] ?? 0)) >= $amount;
        }

        return $user->ai_credits_balance >= $amount;
    }

    public function deductCredits(?User $user, int $amount = 1): bool
    {
        if (! $user) {
            return false;
        }

        // Super Admin in Owner Unlimited Mode: never deduct commercial balance
        if ($this->entitlements->isOwnerUnlimited($user)) {
            return true;
        }

        // Customer Simulation Mode: decrement isolated session credits only
        $sim = $this->entitlements->getSimulationState($user);
        if ($sim) {
            if (! empty($sim['expired']) || ! empty($sim['zero_credits'])) {
                return false;
            }

            $remaining = (int) ($sim['simulated_credits'] ?? 0);
            if ($remaining < $amount) {
                return false;
            }

            $sim['simulated_credits'] = $remaining - $amount;
            session()->put(EntitlementService::SESSION_SIMULATION_KEY, $sim);

            return true;
        }

        return DB::transaction(function () use ($user, $amount) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (! $lockedUser || $lockedUser->ai_credits_balance < $amount) {
                return false;
            }

            $lockedUser->decrement('ai_credits_balance', $amount);
            $user->ai_credits_balance = $lockedUser->ai_credits_balance;

            return true;
        });
    }

    public function getOperationalSpendStats(): array
    {
        $todayUsd = (float) AiCall::whereDate('created_at', today())->sum('cost_usd');
        $totalUsd = (float) AiCall::sum('cost_usd');
        $totalEgp = (float) AiCall::sum('cost_egp');
        $alertThresholdUsd = (float) Setting::get('ai_daily_spend_alert_usd', 10.00);

        $byModel = AiCall::selectRaw('provider, model, COUNT(*) as calls_count, SUM(input_tokens + output_tokens) as tokens, SUM(cost_usd) as cost_usd, SUM(cost_egp) as cost_egp')
            ->groupBy('provider', 'model')
            ->orderByDesc('cost_usd')
            ->get();

        return [
            'today_usd' => round($todayUsd, 4),
            'total_usd' => round($totalUsd, 4),
            'total_egp' => round($totalEgp, 2),
            'alert_threshold_usd' => $alertThresholdUsd,
            'alert_triggered' => $alertThresholdUsd > 0 && $todayUsd >= $alertThresholdUsd,
            'by_model' => $byModel,
        ];
    }
}
