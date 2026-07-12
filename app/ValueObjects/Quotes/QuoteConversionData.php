<?php

namespace App\ValueObjects\Quotes;

use Carbon\CarbonInterface;

final readonly class QuoteConversionData
{
    public function __construct(
        public ?CarbonInterface $scheduledDepartureAt = null,
        public ?CarbonInterface $scheduledArrivalAt = null,
        public ?int $flightTypeId = null,
        public ?int $studentId = null,
        public ?int $pilotId = null,
        public ?int $instructorId = null,
        public int $passengerCount = 0,
        public ?string $dispatchNotes = null,
    ) {}
}
