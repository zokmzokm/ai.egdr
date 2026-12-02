<?php

namespace App\Services\Access;

use App\Models\AiCall;
use App\Models\CreditTransaction;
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
            $newBalance = $lockedUser->fresh()->ai_credits_balance;
            $user->ai_credits_balance = $newBalance;

            CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'deduct',
                'amount' => -$amount,
                'balance_after' => $newBalance,
                'feature' => 'ai_generation',
            ]);

            return true;
        });
    }

    /**
     * Atomically reserve credits with idempotency support before executing a billable operation.
     */
    public function reserve(User $user, int $amount, string $feature, ?string $idempotencyKey = null, array $metadata = []): ?CreditTransaction
    {
        if ($this->entitlements->isOwnerUnlimited($user)) {
            return null;
        }

        if ($idempotencyKey) {
            $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($user, $amount, $feature, $idempotencyKey, $metadata) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (! $lockedUser || $lockedUser->ai_credits_balance < $amount) {
                return null;
            }

            $lockedUser->decrement('ai_credits_balance', $amount);
            $newBalance = $lockedUser->fresh()->ai_credits_balance;
            $user->ai_credits_balance = $newBalance;

            return CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'reserve',
                'amount' => -$amount,
                'balance_after' => $newBalance,
                'feature' => $feature,
                'idempotency_key' => $idempotencyKey,
                'metadata' => $metadata,
            ]);
        });
    }

    /**
     * Refund previously reserved credits on failed execution.
     */
    public function refund(User $user, int $amount, string $feature, ?string $referenceId = null): void
    {
        if ($this->entitlements->isOwnerUnlimited($user) || $amount <= 0) {
            return;
        }

        DB::transaction(function () use ($user, $amount, $feature, $referenceId) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (! $lockedUser) {
                return;
            }

            $lockedUser->increment('ai_credits_balance', $amount);
            $newBalance = $lockedUser->fresh()->ai_credits_balance;
            $user->ai_credits_balance = $newBalance;

            CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'refund',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'feature' => $feature,
                'reference_id' => $referenceId,
            ]);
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
