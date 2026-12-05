<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Shared permission-backed policy base for standard CRUD resources.
 */
abstract class BasePermissionPolicy
{
    abstract protected function viewPermission(): Permission;

    abstract protected function managePermission(): Permission;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission($this->viewPermission());
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->viewPermission());
    }

    public function create(User $user): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function delete(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
