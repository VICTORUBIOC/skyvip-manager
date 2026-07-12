<?php

namespace App\Actions\Flights;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ChangeFlightStatus
{
    public function handle(User $actor, Flight $flight, FlightStatus $toStatus, ?string $notes = null): Flight
    {
        Gate::forUser($actor)->authorize('changeStatus', $flight);

        if ($flight->status === $toStatus) {
            return $flight->refresh()->load(['statusHistory']);
        }

        $this->assertAllowedTransition($flight->status, $toStatus);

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
            FlightStatus::Scheduled => [FlightStatus::Confirmed, FlightStatus::Cancelled],
            FlightStatus::Confirmed => [FlightStatus::InProgress, FlightStatus::Cancelled],
            FlightStatus::InProgress => [FlightStatus::Completed, FlightStatus::Cancelled],
            FlightStatus::Completed,
            FlightStatus::OperationallyClosed,
            FlightStatus::AdministrativelyClosed,
            FlightStatus::Cancelled => [],
        };

        if (! in_array($toStatus, $allowed, true)) {
            throw new InvalidArgumentException("Flight transition [{$fromStatus->value} -> {$toStatus->value}] is not allowed.");
        }
    }
}
