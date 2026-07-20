<?php

namespace App\Actions\Flights;

use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use App\Services\Scheduling\FlightTransitionRequirements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ChangeFlightStatus
{
    public function __construct(private readonly FlightTransitionRequirements $requirements) {}

    public function handle(User $actor, Flight $flight, FlightStatus $toStatus, ?string $notes = null): Flight
    {
        Gate::forUser($actor)->authorize('changeStatus', $flight);

        if ($flight->status === $toStatus) {
            return $flight->refresh()->load(['statusHistory']);
        }

        $this->assertAllowedTransition($flight->status, $toStatus);
        $this->assertActorCanTransition($actor, $flight, $toStatus);
        $this->assertRequirementsMet($flight, $toStatus);

        return DB::transaction(function () use ($actor, $flight, $toStatus, $notes): Flight {
            $fromStatus = $flight->status;

            $flight->forceFill(['status' => $toStatus])->save();

            $flight->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            return $flight->refresh()->load(['statusHistory']);
        });
    }

    private function assertAllowedTransition(FlightStatus $fromStatus, FlightStatus $toStatus): void
    {
        $allowed = match ($fromStatus) {
            FlightStatus::PendingAssignment => [FlightStatus::Scheduled, FlightStatus::Cancelled],
            FlightStatus::Scheduled => [FlightStatus::PreFlight, FlightStatus::Rescheduled, FlightStatus::Cancelled],
            FlightStatus::PreFlight => [FlightStatus::Authorized, FlightStatus::Cancelled],
            FlightStatus::Authorized => [FlightStatus::InFlight, FlightStatus::Cancelled],
            FlightStatus::InFlight => [FlightStatus::Landed, FlightStatus::Cancelled],
            FlightStatus::Landed => [FlightStatus::PostFlight, FlightStatus::Cancelled],
            FlightStatus::PostFlight,
            FlightStatus::OperationallyClosed,
            FlightStatus::Closed,
            FlightStatus::Rescheduled,
            FlightStatus::Cancelled => [],
        };

        if (! in_array($toStatus, $allowed, true)) {
            throw new InvalidArgumentException("Flight transition [{$fromStatus->value} -> {$toStatus->value}] is not allowed.");
        }
    }

    private function assertActorCanTransition(User $actor, Flight $flight, FlightStatus $toStatus): void
    {
        if ($actor->hasRole(RoleName::Administrator->value)) {
            return;
        }

        $operationsTransitions = [
            FlightStatus::Scheduled,
            FlightStatus::PreFlight,
            FlightStatus::Authorized,
            FlightStatus::PostFlight,
            FlightStatus::Rescheduled,
            FlightStatus::Cancelled,
        ];

        if ($actor->hasRole(RoleName::Operations->value) && in_array($toStatus, $operationsTransitions, true)) {
            return;
        }

        if (
            $this->actorIsAssignedCrew($actor, $flight)
            && in_array($toStatus, [FlightStatus::InFlight, FlightStatus::Landed], true)
        ) {
            return;
        }

        throw new InvalidArgumentException("User cannot transition flight to [{$toStatus->value}].");
    }

    private function actorIsAssignedCrew(User $actor, Flight $flight): bool
    {
        $pilotId = $actor->pilot?->id;

        return $pilotId !== null
            && in_array($pilotId, [$flight->pilot_id, $flight->instructor_id], true);
    }

    private function assertRequirementsMet(Flight $flight, FlightStatus $toStatus): void
    {
        $missing = $this->requirements->missingMessages($flight, $toStatus);

        if ($missing !== []) {
            throw new InvalidArgumentException(implode(' ', $missing));
        }
    }
}
