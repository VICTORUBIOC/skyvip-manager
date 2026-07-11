<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Models\User;

class UserPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasRole(RoleName::Administrator->value)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ViewUsers->value);
    }

    public function view(User $user, User $model): bool
    {
        return $user->can(PermissionName::ViewUsers->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::CreateUsers->value);
    }

    public function update(User $user, User $model): bool
    {
        return $user->can(PermissionName::UpdateUsers->value);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->can(PermissionName::DeleteUsers->value);
    }
}
