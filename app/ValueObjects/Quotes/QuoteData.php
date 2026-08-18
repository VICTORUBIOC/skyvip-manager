<?php

namespace App\ValueObjects\Quotes;

use App\ValueObjects\Pricing\QuotePricingInput;
use Carbon\CarbonInterface;

final readonly class QuoteData
{
    /**
     * @param  list<string>|null  $surchargeCodes
     * @param  list<QuoteAssociatedCostData>  $associatedCosts
     * @param  list<QuotePassengerData>  $passengers
     */
    public function __construct(
        public int $customerId,
        public int $aircraftId,
        public int $routeId,
        public ?int $billingProfileId = null,
        public ?int $studentId = null,
        public ?int $flightTypeId = null,
        public ?int $flightMinutes = null,
        public ?int $hobbsMinutes = null,
        public ?int $tariffVersionId = null,
        public string $paymentMethod = 'transfer',
        public string $discountAmount = '0.00',
        public ?string $taxPercentage = null,
        public ?array $surchargeCodes = null,
        public ?CarbonInterface $effectiveAt = null,
        public ?CarbonInterface $expiresAt = null,
        public ?CarbonInterface $commercialDepartureAt = null,
        public ?CarbonInterface $commercialReturnAt = null,
        public ?string $notes = null,
        public int $passengerCount = 1,
        public bool $isRoundTrip = false,
        public array $associatedCosts = [],
        public array $passengers = [],
    ) {}

    public function pricingInput(): QuotePricingInput
    {
        return new QuotePricingInput(
            aircraftId: $this->aircraftId,
            routeId: $this->routeId,
            flightMinutes: $this->flightMinutes,
            hobbsMinutes: $this->hobbsMinutes,
            tariffVersionId: $this->tariffVersionId,
            paymentMethod: $this->paymentMethod,
            discountAmount: $this->discountAmount,
            taxPercentage: $this->taxPercentage,
            surchargeCodes: $this->surchargeCodes,
            effectiveAt: $this->effectiveAt,
            associatedCosts: $this->associatedCosts,
        );
    }
}
