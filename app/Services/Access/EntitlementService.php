<?php

namespace App\Services\Access;

use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;

class EntitlementService
{
    public const SESSION_SIMULATION_KEY = 'owner_customer_simulation';

    public const FEATURES = [
        'projects',
        'keywords',
        'articles',
        'ai_generations',
        'geo_scans',
        'competitor_analysis',
        'reports',
        'technical_audits',
        'wordpress_integrations',
        'rank_tracker',
        'all_ai_models',
        'all_subscription_features',
    ];

    public function isOwnerUnlimited(?User $user): bool
    {
        if (! $user || ! $user->is_admin) {
            return false;
        }

        return ! $this->isSimulating($user);
    }

    public function isSimulating(?User $user): bool
    {
        if (! $user || ! $user->is_admin) {
            return false;
        }

        return session()->has(self::SESSION_SIMULATION_KEY);
    }

    public function getSimulationState(?User $user): ?array
    {
        if (! $this->isSimulating($user)) {
            return null;
        }

        return session()->get(self::SESSION_SIMULATION_KEY);
    }

    public function startSimulation(User $admin, string $planSlug = 'free', bool $expired = false, bool $zeroCredits = false): array
    {
        abort_unless($admin->is_admin, 403);

        $plan = Plan::where('slug', $planSlug)->first();
        $state = [
            'plan_slug' => $plan?->slug ?? $planSlug,
            'plan_name' => $plan?->name ?? ucfirst($planSlug),
            'plan_id' => $plan?->id,
            'expired' => $expired,
            'zero_credits' => $zeroCredits,
            'simulated_credits' => $zeroCredits ? 0 : ($plan?->ai_credits_limit ?? 10),
            'projects_limit' => $plan?->projects_limit ?? 1,
            'keywords_limit' => $plan?->keywords_limit ?? 10,
            'articles_limit' => $plan?->articles_limit ?? 5,
            'started_at' => now()->toIso8601String(),
        ];

        session()->put(self::SESSION_SIMULATION_KEY, $state);
        AdminAuditLog::record($admin, 'enter_customer_simulation', 'customer_simulation', $state);

        return $state;
    }

    public function exitSimulation(User $admin): void
    {
        abort_unless($admin->is_admin, 403);

        $previous = session()->pull(self::SESSION_SIMULATION_KEY);
        if ($previous) {
            AdminAuditLog::record($admin, 'exit_customer_simulation', 'owner_unlimited', ['previous' => $previous]);
        }
    }

    public function canAccessFeature(?User $user, string $feature): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isOwnerUnlimited($user)) {
            return true;
        }

        $sim = $this->getSimulationState($user);
        if ($sim) {
            if (! empty($sim['expired']) || ! empty($sim['zero_credits'])) {
                return in_array($feature, ['projects', 'keywords'], true);
            }

            if (($sim['plan_slug'] ?? 'free') === 'free') {
                return in_array($feature, ['projects', 'keywords', 'articles', 'rank_tracker'], true);
            }

            return true;
        }

        // Regular customer: active subscription or available credits unlocks core tools
        $hasActiveSub = $this->hasActiveSubscription($user);
        if ($hasActiveSub) {
            return true;
        }

        // Free tier / starter credits
        return in_array($feature, ['projects', 'keywords', 'articles', 'geo_scans', 'rank_tracker'], true);
    }

    public function shouldShowPaywall(?User $user): bool
    {
        if (! $user) {
            return true;
        }

        if ($this->isOwnerUnlimited($user)) {
            return false;
        }

        $sim = $this->getSimulationState($user);
        if ($sim) {
            return ! empty($sim['expired']) || ! empty($sim['zero_credits']);
        }

        return ! $this->hasActiveSubscription($user) && $user->ai_credits_balance <= 0;
    }

    public function hasActiveSubscription(User $user): bool
    {
        if ($this->isOwnerUnlimited($user)) {
            return true;
        }

        $sim = $this->getSimulationState($user);
        if ($sim) {
            return empty($sim['expired']) && ($sim['plan_slug'] ?? 'free') !== 'free';
        }

        return Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->exists();
    }

    public function getEffectivePlan(User $user): ?Plan
    {
        $sim = $this->getSimulationState($user);
        if ($sim && ! empty($sim['plan_id'])) {
            return Plan::find($sim['plan_id']);
        }

        $sub = Subscription::with('plan')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        return $sub?->plan;
    }
}
