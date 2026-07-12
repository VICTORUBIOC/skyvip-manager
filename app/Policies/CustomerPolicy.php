<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ViewCustomers->value);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can(PermissionName::ViewCustomers->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::CreateCustomers->value);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can(PermissionName::UpdateCustomers->value);
    }
}
