<?php

namespace App\Services\Access;

use App\Models\User;

class QuotaService
{
    public function __construct(
        protected EntitlementService $entitlements = new EntitlementService
    ) {}

    public function canCreateProject(User $user): bool
    {
        if ($this->entitlements->isOwnerUnlimited($user)) {
            return true;
        }

        $sim = $this->entitlements->getSimulationState($user);
        if ($sim) {
            if (! empty($sim['expired'])) {
                return false;
            }

            return $user->projects()->count() < (int) ($sim['projects_limit'] ?? 1);
        }

        $plan = $this->entitlements->getEffectivePlan($user);
        $limit = $plan?->projects_limit ?? 2;

        return $user->projects()->count() < $limit;
    }

    public function canAddKeyword(User $user, int $currentProjectKeywordsCount): bool
    {
        if ($this->entitlements->isOwnerUnlimited($user)) {
            return true;
        }

        $sim = $this->entitlements->getSimulationState($user);
        if ($sim) {
            if (! empty($sim['expired'])) {
                return false;
            }

            return $currentProjectKeywordsCount < (int) ($sim['keywords_limit'] ?? 10);
        }

        $plan = $this->entitlements->getEffectivePlan($user);
        $limit = $plan?->keywords_limit ?? 20;

        return $currentProjectKeywordsCount < $limit;
    }

    public function getRemainingSummary(User $user): array
    {
        if ($this->entitlements->isOwnerUnlimited($user)) {
            return [
                'unlimited' => true,
                'projects_limit' => null,
                'keywords_limit' => null,
                'articles_limit' => null,
            ];
        }

        $sim = $this->entitlements->getSimulationState($user);
        if ($sim) {
            return [
                'unlimited' => false,
                'projects_limit' => (int) ($sim['projects_limit'] ?? 1),
                'keywords_limit' => (int) ($sim['keywords_limit'] ?? 10),
                'articles_limit' => (int) ($sim['articles_limit'] ?? 5),
            ];
        }

        $plan = $this->entitlements->getEffectivePlan($user);

        return [
            'unlimited' => false,
            'projects_limit' => $plan?->projects_limit ?? 2,
            'keywords_limit' => $plan?->keywords_limit ?? 20,
            'articles_limit' => $plan?->articles_limit ?? 10,
        ];
    }
}
