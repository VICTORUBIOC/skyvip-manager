<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\FuelAdvance;
use App\Models\User;

class FuelAdvancePolicy
{
    public function view(User $user, FuelAdvance $advance): bool { return $user->can(PermissionName::ViewFuelReports->value); }
    public function create(User $user): bool { return $user->can(PermissionName::ManageFuelAdvances->value); }
}
