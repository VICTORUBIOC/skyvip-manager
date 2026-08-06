<?php

namespace App\ValueObjects\Flights;

use Carbon\CarbonInterface;

final readonly class FlightParameterData
{
    public function __construct(
        public ?CarbonInterface $actualDepartureAt = null,
        public ?CarbonInterface $actualArrivalAt = null,
        public ?string $hobbsStart = null,
        public ?string $hobbsEnd = null,
        public ?string $flightStart = null,
        public ?string $flightEnd = null,
        public ?string $fuelBefore = null,
        public ?string $fuelAfter = null,
        public ?string $notes = null,
        public bool $noIncidentsDeclared = false,
    ) {}
}
