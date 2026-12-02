<?php

namespace App\Policies;

use App\Models\GeoFix;
use App\Models\User;

class GeoFixPolicy
{
    public function view(User $user, GeoFix $fix): bool
    {
        return $fix->project && $fix->project->user_id === $user->id;
    }

    public function publish(User $user, GeoFix $fix): bool
    {
        return $fix->project && $fix->project->user_id === $user->id;
    }

    public function retest(User $user, GeoFix $fix): bool
    {
        return $fix->project && $fix->project->user_id === $user->id;
    }
}
