<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->hasRole(UserRole::AdminUtama, UserRole::Pengurus)) {
            return true;
        }

        return $user->isAnggota() && $user->member?->id === $attendance->member_id;
    }

    public function verify(User $user): bool
    {
        return $user->hasRole(UserRole::AdminUtama, UserRole::Pengurus);
    }
}
