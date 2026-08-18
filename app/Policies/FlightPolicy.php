<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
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
        if (! $user->can(PermissionName::ViewFlights->value)) {
            return false;
        }

        if ($user->hasAnyRole([
            RoleName::Administrator->value,
            RoleName::Management->value,
            RoleName::Operations->value,
            RoleName::Commercial->value,
        ])) {
            return true;
        }

        $pilotId = $user->pilot?->id;

        return $pilotId !== null
            && in_array($pilotId, [$flight->pilot_id, $flight->instructor_id], true);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::CreateFlights->value);
    }

    public function update(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::UpdateFlights->value)
            && in_array($flight->status, [FlightStatus::PendingAssignment, FlightStatus::Scheduled, FlightStatus::Rescheduled], true);
    }

    public function changeStatus(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::ChangeFlightStatus->value)
            && ! in_array($flight->status, [FlightStatus::Closed, FlightStatus::Cancelled], true);
    }

    public function recordParameters(User $user, Flight $flight): bool
    {
        return $user->can(PermissionName::RecordFlightParameters->value)
            && $this->view($user, $flight);
    }

    public function operationallyClose(User $user, Flight $flight): bool
    {
        if (! $user->can(PermissionName::OperationallyCloseFlights->value) || ! $this->view($user, $flight)) {
            return false;
        }

        return $user->hasRole(RoleName::Administrator->value)
            || $user->hasRole(RoleName::Operations->value)
            || $user->hasRole(RoleName::Commercial->value)
            || $this->assignedCrew($user, $flight);
    }

    public function administrativelyClose(User $user, Flight $flight): bool
    {
        if (! $user->can(PermissionName::AdministrativelyCloseFlights->value) || ! $this->view($user, $flight)) {
            return false;
        }

        return $user->hasAnyRole([
            RoleName::Administrator->value,
            RoleName::Operations->value,
            RoleName::Commercial->value,
        ]);
    }

    private function assignedCrew(User $user, Flight $flight): bool
    {
        $pilotId = $user->pilot?->id;

        return $pilotId !== null
            && in_array($pilotId, [$flight->pilot_id, $flight->instructor_id], true);
    }
}
