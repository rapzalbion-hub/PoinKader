<?php

namespace App\Policies;

use App\Models\AppNotification;
use App\Models\User;

class NotificationPolicy
{
    public function view(User $user, AppNotification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    public function markAsRead(User $user, AppNotification $notification): bool
    {
        return $notification->user_id === $user->id;
    }
}
