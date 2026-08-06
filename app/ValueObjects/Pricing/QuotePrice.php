<?php

namespace App\ValueObjects\Pricing;

final readonly class QuotePrice
{
    /**
     * @param  list<array<string, mixed>>  $charges
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        public int $tariffVersionId,
        public int $aircraftId,
        public int $routeId,
        public int $flightMinutes,
        public int $hobbsMinutes,
        public string $paymentMethod,
        public string $currency,
        public string $baseAmount,
        public string $discountAmount,
        public string $taxAmount,
        public string $surchargeAmount,
        public string $totalAmount,
        public string $associatedBillableAmount,
        public string $internalCostAmount,
        public string $estimatedCostAmount,
        public string $estimatedMarginAmount,
        public array $charges,
        public array $associatedCosts,
        public array $snapshot,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function quoteAttributes(): array
    {
        return [
            'tariff_version_id' => $this->tariffVersionId,
            'aircraft_id' => $this->aircraftId,
            'route_id' => $this->routeId,
            'quoted_flight_minutes' => $this->flightMinutes,
            'quoted_hobbs_minutes' => $this->hobbsMinutes,
            'base_amount' => $this->baseAmount,
            'discount_amount' => $this->discountAmount,
            'tax_amount' => $this->taxAmount,
            'surcharge_amount' => $this->surchargeAmount,
            'total_amount' => $this->totalAmount,
            'currency' => $this->currency,
            'pricing_snapshot' => $this->snapshot,
        ];
    }
}
