<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }

    public function view(User $user, Member $member): bool
    {
        if ($user->hasRole(UserRole::AdminUtama, UserRole::Pengurus)) {
            return true;
        }

        return $user->isAnggota() && $member->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }

    public function update(User $user, Member $member): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }

    public function toggleStatus(User $user, Member $member): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }
}
