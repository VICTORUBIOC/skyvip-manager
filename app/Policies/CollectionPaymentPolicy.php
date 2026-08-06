<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\CollectionPayment;
use App\Models\User;

class CollectionPaymentPolicy
{
    public function view(User $user, CollectionPayment $payment): bool { return $user->can(PermissionName::ViewCollections->value); }
    public function create(User $user): bool { return $user->can(PermissionName::RecordCollections->value); }
    public function void(User $user, CollectionPayment $payment): bool { return $user->can(PermissionName::VoidCollections->value) && $payment->isValid(); }
}
