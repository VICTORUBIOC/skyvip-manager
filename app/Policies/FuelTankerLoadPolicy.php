<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\FuelTankerLoad;
use App\Models\User;

class FuelTankerLoadPolicy
{
    public function view(User $user, FuelTankerLoad $load): bool { return $user->can(PermissionName::ViewFuelReports->value); }
    public function create(User $user): bool { return $user->can(PermissionName::ManageFuelAdvances->value); }
}
