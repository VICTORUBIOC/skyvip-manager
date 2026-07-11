<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;

class FlightPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ViewFlights->value);
    }

    public function view(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::ViewFlights->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::CreateFlights->value);
    }

    public function update(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::UpdateFlights->value)
            && $flight->status === FlightStatus::Scheduled;
    }

    public function changeStatus(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::ChangeFlightStatus->value)
            && $flight->status !== FlightStatus::AdministrativelyClosed;
    }
}
