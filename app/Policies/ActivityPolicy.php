<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Activity $activity): bool
    {
        if ($user->hasRole(UserRole::AdminUtama, UserRole::Pengurus)) {
            return true;
        }

        $member = $user->member;
        if (! $member || $activity->archived_at !== null) {
            return false;
        }

        return $activity->status->isVisibleToMembers()
            && $activity->target_organization->allowsOrganization($member->organization);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus) && ! $activity->hasHistory();
    }
}
