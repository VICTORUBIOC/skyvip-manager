<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\FuelMovement;
use App\Models\User;

class FuelMovementPolicy
{
    public function create(User $user): bool
    {
        return $user->can(PermissionName::RecordFuelMovements->value);
    }

    public function view(User $user, FuelMovement $movement): bool
    {
        return $user->can(PermissionName::RecordFuelMovements->value)
            || $user->can(PermissionName::ViewFuelReports->value);
    }

    public function update(User $user, FuelMovement $movement): bool
    {
        return $user->can(PermissionName::RecordFuelMovements->value);
    }
}
