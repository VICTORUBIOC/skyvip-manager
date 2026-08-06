<?php

namespace App\ValueObjects\Quotes;

final readonly class QuoteAssociatedCostData
{
    public function __construct(
        public int $conceptId,
        public ?string $description,
        public string $quantity,
        public string $unitAmount,
        public bool $isBillable,
        public bool $isInternalCost,
        public bool $isTaxable,
        public ?string $notes = null,
        public ?int $sortOrder = null,
    ) {}
}
