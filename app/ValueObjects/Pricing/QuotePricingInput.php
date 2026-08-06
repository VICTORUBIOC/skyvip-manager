<?php

namespace App\ValueObjects\Pricing;

use App\ValueObjects\Quotes\QuoteAssociatedCostData;
use Carbon\CarbonInterface;

final readonly class QuotePricingInput
{
    /**
     * @param  list<string>|null  $surchargeCodes
     * @param  list<QuoteAssociatedCostData>  $associatedCosts
     */
    public function __construct(
        public int $aircraftId,
        public int $routeId,
        public ?int $flightMinutes = null,
        public ?int $hobbsMinutes = null,
        public ?int $tariffVersionId = null,
        public string $paymentMethod = 'transfer',
        public string $discountAmount = '0.00',
        public ?string $taxPercentage = null,
        public ?array $surchargeCodes = null,
        public ?CarbonInterface $effectiveAt = null,
        public array $associatedCosts = [],
    ) {}
}
