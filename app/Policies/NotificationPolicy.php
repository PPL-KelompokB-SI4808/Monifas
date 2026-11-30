<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Notification $notification): bool
    {
        return $user->is_active && (int) $notification->user_id === (int) $user->id;
    }

    public function delete(User $user, Notification $notification): bool
    {
        return $user->is_active && (int) $notification->user_id === (int) $user->id;
    }
}
