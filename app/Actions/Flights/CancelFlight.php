<?php

namespace App\Actions\Flights;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use InvalidArgumentException;

class CancelFlight
{
    public function __construct(private readonly ChangeFlightStatus $changeFlightStatus) {}

    public function handle(User $actor, Flight $flight, ?string $notes = null): Flight
    {
        if ($flight->status !== FlightStatus::PendingAssignment) {
            throw new InvalidArgumentException('Solo se puede cancelar un vuelo antes de su gestión inicial.');
        }

        return $this->changeFlightStatus->handle(
            actor: $actor,
            flight: $flight,
            toStatus: FlightStatus::Cancelled,
            notes: $notes,
        );
    }
}
