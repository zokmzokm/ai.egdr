<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Services\Access\QuotaService;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $project->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return (new QuotaService)->canCreateProject($user);
    }

    public function update(User $user, Project $project): bool
    {
        return $project->user_id === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $project->user_id === $user->id;
    }
}
