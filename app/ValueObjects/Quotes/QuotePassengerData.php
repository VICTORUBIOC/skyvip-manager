<?php

namespace App\ValueObjects\Quotes;

final readonly class QuotePassengerData
{
    public function __construct(
        public string $documentType,
        public string $documentNumber,
        public string $names,
    ) {}
}
