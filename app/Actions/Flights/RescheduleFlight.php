<?php

namespace App\Actions\Flights;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class RescheduleFlight
{
    public function __construct(private readonly UpdateFlight $updateFlight) {}

    public function handle(
        User $actor,
        Flight $flight,
        CarbonInterface $scheduledDepartureAt,
        ?CarbonInterface $scheduledArrivalAt,
    ): Flight {
        if (! in_array($flight->status, [FlightStatus::Scheduled, FlightStatus::Rescheduled], true)) {
            throw new InvalidArgumentException('Solo se puede reprogramar un vuelo programado.');
        }

        return $this->updateFlight->handle($actor, $flight, new FlightData(
            customerId: $flight->customer_id,
            aircraftId: $flight->aircraft_id,
            flightTypeId: $flight->flight_type_id,
            scheduledDepartureAt: $scheduledDepartureAt,
            scheduledArrivalAt: $scheduledArrivalAt,
            quoteId: $flight->quote_id,
            studentId: $flight->student_id,
            routeId: $flight->route_id,
            pilotId: $flight->pilot_id,
            instructorId: $flight->instructor_id,
            passengerCount: $flight->passenger_count,
            dispatchNotes: $flight->dispatch_notes,
        ));
    }
}
