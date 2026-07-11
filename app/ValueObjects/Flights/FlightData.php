<?php

namespace App\ValueObjects\Flights;

use Carbon\CarbonInterface;

final readonly class FlightData
{
    public function __construct(
        public int $customerId,
        public int $aircraftId,
        public int $flightTypeId,
        public CarbonInterface $scheduledDepartureAt,
        public ?CarbonInterface $scheduledArrivalAt = null,
        public ?int $quoteId = null,
        public ?int $studentId = null,
        public ?int $routeId = null,
        public ?int $pilotId = null,
        public ?int $instructorId = null,
        public int $passengerCount = 0,
        public ?string $dispatchNotes = null,
    ) {}
}
