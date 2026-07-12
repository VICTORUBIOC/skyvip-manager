<?php

namespace App\Actions\Flights;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Flights\FlightData;
use InvalidArgumentException;

class ManageConvertedFlight
{
    public function __construct(
        private readonly UpdateFlight $updateFlight,
        private readonly ChangeFlightStatus $changeFlightStatus,
    ) {}

    public function handle(User $actor, Flight $flight, FlightData $data): Flight
    {
        if (! in_array($flight->status, [FlightStatus::PendingAssignment, FlightStatus::Scheduled], true)) {
            throw new InvalidArgumentException("Flight [{$flight->id}] cannot be managed from status [{$flight->status->value}].");
        }

        $updated = $this->updateFlight->handle($actor, $flight, $data);

        if ($updated->status === FlightStatus::PendingAssignment) {
            return $this->changeFlightStatus->handle(
                actor: $actor,
                flight: $updated,
                toStatus: FlightStatus::Scheduled,
                notes: 'Vuelo programado desde gestion inicial.',
            );
        }

        return $updated->refresh()->load(['statusHistory']);
    }
}
