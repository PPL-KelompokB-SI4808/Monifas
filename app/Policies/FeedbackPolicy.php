<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Feedback;
use App\Models\User;

class FeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::SupportingFeedbackView);
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $user->hasPermission(Permission::SupportingFeedbackView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::SupportingFeedbackCreate);
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return $user->is_active && (int) $feedback->user_id === (int) $user->id;
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission(Permission::SupportingFeedbackDeleteAny)) {
            return true;
        }

        return (int) $feedback->user_id === (int) $user->id;
    }

    public function respond(User $user, Feedback $feedback): bool
    {
        return $user->hasPermission(Permission::SupportingFeedbackRespond);
    }
}
