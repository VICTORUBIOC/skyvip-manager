<?php

namespace App\ValueObjects\Fuel;

use App\Enums\Fuel\FuelMovementType;
use Carbon\CarbonInterface;

final readonly class FuelMovementData
{
    public function __construct(
        public int $fuelLocationId,
        public FuelMovementType $type,
        public string $quantity,
        public CarbonInterface $occurredAt,
        public ?int $aircraftId = null,
        public ?int $flightId = null,
        public ?string $unitCost = null,
        public string $currency = 'USD',
        public ?string $notes = null,
        public ?string $movementDate = null,
        public ?string $referenceNumber = null,
    ) {}
}
