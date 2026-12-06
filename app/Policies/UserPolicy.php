<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAnyPengurus(User $user): bool
    {
        return $user->isAdminUtama();
    }

    public function createPengurus(User $user): bool
    {
        return $user->isAdminUtama();
    }

    public function updatePengurus(User $user, User $target): bool
    {
        return $user->isAdminUtama() && $target->isPengurus();
    }

    public function toggleActive(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($user->isAdminUtama()) {
            return ! $target->isAdminUtama();
        }

        if ($user->isPengurus()) {
            return $target->role === UserRole::Anggota;
        }

        return false;
    }

    public function createMember(User $user): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }
}
