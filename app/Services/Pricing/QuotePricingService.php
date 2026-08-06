<?php

namespace App\Services\Pricing;

use App\Models\AircraftHourlyRate;
use App\Models\Aircraft;
use App\Models\AircraftRouteEstimate;
use App\Models\TariffPaymentMethod;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use App\ValueObjects\Pricing\QuotePrice;
use App\ValueObjects\Pricing\QuotePricingInput;
use App\ValueObjects\Quotes\QuoteAssociatedCostData;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use RuntimeException;

class QuotePricingService
{
    public function calculate(QuotePricingInput $input): QuotePrice
    {
        $tariff = $this->tariff($input);
        $rate = $this->rate($tariff, $input->aircraftId);
        $estimate = $this->routeEstimate($tariff, $input->aircraftId, $input->routeId);

        if (! $estimate instanceof AircraftRouteEstimate && $input->flightMinutes === null) {
            throw new RuntimeException('No route estimate is configured for the selected aircraft and route.');
        }

        $flightMinutes = $input->flightMinutes ?? $estimate->estimated_flight_minutes;
        $hobbsMinutes = $input->hobbsMinutes ?? $estimate?->estimated_hobbs_minutes ?? $flightMinutes;
        $this->assertPositiveMinutes($flightMinutes, 'flightMinutes');
        $this->assertPositiveMinutes($hobbsMinutes, 'hobbsMinutes');

        $chargeableMinutes = max(
            $this->billingMinutes($flightMinutes, $hobbsMinutes),
            $this->minimumMinutes((string) $rate->minimum_hours),
        );

        $baseCents = $this->hourlyAmount((string) $rate->hourly_rate, $chargeableMinutes);
        $manualDiscountCents = $this->moneyToCents($input->discountAmount);

        if ($manualDiscountCents > $baseCents) {
            throw new InvalidArgumentException('Quote discount cannot be greater than the base amount.');
        }

        $paymentAdjustment = $this->paymentAdjustment($tariff, $input->paymentMethod, $baseCents - $manualDiscountCents);
        $discountCents = $manualDiscountCents + $paymentAdjustment['discount_cents'];

        if ($discountCents > $baseCents) {
            throw new InvalidArgumentException('Quote discount cannot be greater than the base amount.');
        }

        $surchargeCharges = $this->surchargeCharges(
            tariff: $tariff,
            aircraftId: $input->aircraftId,
            routeId: $input->routeId,
            codes: $input->surchargeCodes,
            baseAfterDiscountCents: $baseCents - $discountCents,
        );
        $charges = array_values(array_filter([...$surchargeCharges, $paymentAdjustment['charge']]));
        $tariffSurchargeCents = array_sum(array_column($charges, 'amount_cents'));
        $associatedCosts = $this->associatedCosts($input->associatedCosts);
        $associatedBillableCents = array_sum(array_column(array_filter($associatedCosts, fn (array $cost): bool => $cost['is_billable']), 'total_cents'));
        $associatedTaxableCents = array_sum(array_column(array_filter($associatedCosts, fn (array $cost): bool => $cost['is_billable'] && $cost['is_taxable']), 'total_cents'));
        $internalCostCents = array_sum(array_column(array_filter($associatedCosts, fn (array $cost): bool => $cost['is_internal_cost']), 'total_cents'));
        $surchargeCents = $tariffSurchargeCents + $associatedBillableCents;

        $taxPercentage = $input->taxPercentage
            ?? $tariff->tax_percentage
            ?? (string) config('skyvip.pricing.tax_percentage', '0.000');
        $subtotalCents = $baseCents - $discountCents + $tariffSurchargeCents + $associatedBillableCents;
        $taxableCents = $baseCents - $discountCents + $tariffSurchargeCents + $associatedTaxableCents;
        $taxCents = $this->percentageOf($taxableCents, $taxPercentage);
        $totalCents = $subtotalCents + $taxCents;

        $currency = $rate->currency ?: $tariff->currency ?: (string) config('skyvip.pricing.currency', 'USD');
        $aircraft = Aircraft::query()->find($input->aircraftId);
        $operationalHourlyCost = (string) ($aircraft?->aircraft_hourly_cost ?? '0.0000');
        $standardOperationalCostCents = $this->operationalMinutesCost($flightMinutes, $operationalHourlyCost);
        $estimatedCostCents = $standardOperationalCostCents + $internalCostCents;
        $snapshotCharges = array_map(
            fn (array $charge): array => [
                'code' => $charge['code'],
                'name' => $charge['name'],
                'category' => $charge['category'],
                'amount' => $this->centsToMoney($charge['amount_cents']),
                'source' => $charge['source'],
            ],
            $charges,
        );

        $snapshot = [
            'provisional' => (bool) config('skyvip.pricing.provisional', true),
            'rule' => 'Configuracion provisional; no define reglas finales de IVA, recargos o forma de pago.',
            'tariff_version_id' => $tariff->id,
            'aircraft_id' => $input->aircraftId,
            'route_id' => $input->routeId,
            'rate' => [
                'hourly_rate' => $this->centsToMoney($this->moneyToCents((string) $rate->hourly_rate)),
                'minimum_hours' => (string) $rate->minimum_hours,
                'currency' => $currency,
            ],
            'time' => [
                'flight_minutes' => $flightMinutes,
                'hobbs_minutes' => $hobbsMinutes,
                'billing_minutes_source' => (string) config('skyvip.pricing.billing_minutes_source', 'flight'),
                'chargeable_minutes' => $chargeableMinutes,
            ],
            'payment_method' => [
                'code' => $input->paymentMethod,
                'name' => $paymentAdjustment['name'],
                'discount_percentage' => $paymentAdjustment['discount_percentage'],
                'surcharge_percentage' => $paymentAdjustment['surcharge_percentage'],
            ],
            'discount' => $this->centsToMoney($discountCents),
            'manual_discount' => $this->centsToMoney($manualDiscountCents),
            'payment_discount' => $this->centsToMoney($paymentAdjustment['discount_cents']),
            'tax' => [
                'percentage' => $taxPercentage,
                'amount' => $this->centsToMoney($taxCents),
            ],
            'surcharges' => $snapshotCharges,
            'associated_costs' => array_map(fn (array $cost): array => $this->snapshotAssociatedCost($cost), $associatedCosts),
            'summary' => [
                'associated_billable' => $this->centsToMoney($associatedBillableCents),
                'subtotal' => $this->centsToMoney($subtotalCents),
                'internal_costs' => $this->centsToMoney($internalCostCents),
                'standard_operational_cost' => $this->centsToMoney($standardOperationalCostCents),
                'estimated_cost' => $this->centsToMoney($estimatedCostCents),
                'estimated_margin' => $this->centsToMoney($totalCents - $estimatedCostCents),
            ],
            'operational_costing' => [
                'hourly_cost' => $operationalHourlyCost,
                'fuel_included' => true,
                'source' => 'aircraft.aircraft_hourly_cost',
            ],
        ];

        return new QuotePrice(
            tariffVersionId: $tariff->id,
            aircraftId: $input->aircraftId,
            routeId: $input->routeId,
            flightMinutes: $flightMinutes,
            hobbsMinutes: $hobbsMinutes,
            paymentMethod: $input->paymentMethod,
            currency: $currency,
            baseAmount: $this->centsToMoney($baseCents),
            discountAmount: $this->centsToMoney($discountCents),
            taxAmount: $this->centsToMoney($taxCents),
            surchargeAmount: $this->centsToMoney($surchargeCents),
            totalAmount: $this->centsToMoney($totalCents),
            associatedBillableAmount: $this->centsToMoney($associatedBillableCents),
            internalCostAmount: $this->centsToMoney($internalCostCents),
            estimatedCostAmount: $this->centsToMoney($estimatedCostCents),
            estimatedMarginAmount: $this->centsToMoney($totalCents - $estimatedCostCents),
            charges: array_map(
                fn (array $charge): array => [
                    'code' => $charge['code'],
                    'name' => $charge['name'],
                    'category' => $charge['category'],
                    'amount' => $this->centsToMoney($charge['amount_cents']),
                    'snapshot' => [
                        'source' => $charge['source'],
                    ],
                ],
                $charges,
            ),
            associatedCosts: array_map(fn (array $cost): array => $this->snapshotAssociatedCost($cost), $associatedCosts),
            snapshot: $snapshot,
        );
    }

    /**
     * @param  list<QuoteAssociatedCostData>  $costs
     * @return list<array<string, mixed>>
     */
    private function associatedCosts(array $costs): array
    {
        return array_map(function (QuoteAssociatedCostData $cost): array {
            $quantity = $this->decimalToUnits($cost->quantity, 2);
            $unitAmount = $this->decimalToUnits($cost->unitAmount, 4);

            if ($quantity <= 0 || $unitAmount < 0) {
                throw new InvalidArgumentException('La cantidad y el valor unitario de un concepto deben ser decimales válidos no negativos.');
            }

            if (! $cost->isBillable && ! $cost->isInternalCost) {
                throw new InvalidArgumentException('Cada concepto debe ser cobrable o registrarse como costo interno.');
            }

            return [
                'concept_id' => $cost->conceptId,
                'description' => $cost->description,
                'quantity' => $this->unitsToDecimal($quantity, 2),
                'unit_amount' => $this->unitsToDecimal($unitAmount, 4),
                'total_cents' => intdiv(($quantity * $unitAmount) + 5000, 10000),
                'is_billable' => $cost->isBillable,
                'is_internal_cost' => $cost->isInternalCost,
                'is_taxable' => $cost->isTaxable,
                'notes' => $cost->notes,
                'sort_order' => $cost->sortOrder,
            ];
        }, $costs);
    }

    private function operationalMinutesCost(int $minutes, string $hourlyCost): int
    {
        if (preg_match('/^(\d{1,8})(?:\.(\d{1,4}))?$/', $hourlyCost, $matches) !== 1) {
            return 0;
        }

        $rateCents = intdiv((((int) $matches[1] * 10000) + (int) str_pad($matches[2] ?? '', 4, '0')) + 50, 100);

        return intdiv(($minutes * $rateCents) + 30, 60);
    }

    /**
     * @param  array<string, mixed>  $cost
     * @return array<string, mixed>
     */
    private function snapshotAssociatedCost(array $cost): array
    {
        $totalCents = $cost['total_cents'];
        unset($cost['total_cents']);

        return [
            ...$cost,
            'total_amount' => $this->centsToMoney($totalCents),
        ];
    }

    private function tariff(QuotePricingInput $input): TariffVersion
    {
        if ($input->tariffVersionId !== null) {
            $tariff = TariffVersion::query()->find($input->tariffVersionId);

            if ($tariff instanceof TariffVersion) {
                return $tariff;
            }

            throw new RuntimeException('Configured tariff version was not found.');
        }

        $date = ($input->effectiveAt ?? CarbonImmutable::now())->toDateString();
        $tariff = TariffVersion::query()
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $date)
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date))
            ->orderByDesc('starts_on')
            ->first();

        if ($tariff instanceof TariffVersion) {
            return $tariff;
        }

        throw new RuntimeException('No active tariff version is available for quote pricing.');
    }

    private function rate(TariffVersion $tariff, int $aircraftId): AircraftHourlyRate
    {
        $rate = AircraftHourlyRate::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('aircraft_id', $aircraftId)
            ->first();

        if ($rate instanceof AircraftHourlyRate) {
            return $rate;
        }

        throw new RuntimeException('No hourly rate is configured for the selected aircraft.');
    }

    private function routeEstimate(TariffVersion $tariff, int $aircraftId, int $routeId): ?AircraftRouteEstimate
    {
        return AircraftRouteEstimate::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('aircraft_id', $aircraftId)
            ->where('route_id', $routeId)
            ->first();
    }

    /**
     * @param  list<string>|null  $codes
     * @return list<array<string, mixed>>
     */
    private function surchargeCharges(
        TariffVersion $tariff,
        int $aircraftId,
        int $routeId,
        ?array $codes,
        int $baseAfterDiscountCents,
    ): array {
        $query = TariffSurcharge::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('aircraft_id')->orWhere('aircraft_id', $aircraftId))
            ->where(fn ($query) => $query->whereNull('route_id')->orWhere('route_id', $routeId))
            ->orderBy('code');

        if ($codes !== null) {
            if ($codes === []) {
                return [];
            }

            $query->whereIn('code', $codes);
        }

        return $query->get()
            ->map(function (TariffSurcharge $surcharge) use ($baseAfterDiscountCents): array {
                $fixedCents = $surcharge->amount === null ? 0 : $this->moneyToCents((string) $surcharge->amount);
                $percentageCents = $surcharge->percentage === null
                    ? 0
                    : $this->percentageOf($baseAfterDiscountCents, (string) $surcharge->percentage);

                return [
                    'code' => $surcharge->code,
                    'name' => $surcharge->name,
                    'category' => 'surcharge',
                    'amount_cents' => $fixedCents + $percentageCents,
                    'source' => [
                        'type' => 'tariff_surcharge',
                        'tariff_surcharge_id' => $surcharge->id,
                        'fixed_amount' => $surcharge->amount,
                        'percentage' => $surcharge->percentage,
                    ],
                ];
            })
            ->filter(fn (array $charge): bool => $charge['amount_cents'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     name: string,
     *     discount_cents: int,
     *     discount_percentage: string|null,
     *     surcharge_percentage: string|null,
     *     charge: array<string, mixed>|null
     * }
     */
    private function paymentAdjustment(TariffVersion $tariff, string $paymentMethod, int $baseAfterDiscountCents): array
    {
        $method = TariffPaymentMethod::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('code', $paymentMethod)
            ->where('is_active', true)
            ->first();

        if ($method instanceof TariffPaymentMethod) {
            $discountCents = $method->discount_percentage === null
                ? 0
                : $this->percentageOf($baseAfterDiscountCents, (string) $method->discount_percentage);

            $fixedCents = $method->amount === null ? 0 : $this->moneyToCents((string) $method->amount);
            $surchargeCents = $method->surcharge_percentage === null
                ? 0
                : $this->percentageOf($baseAfterDiscountCents, (string) $method->surcharge_percentage);
            $chargeCents = $fixedCents + $surchargeCents;

            return [
                'name' => $method->name,
                'discount_cents' => $discountCents,
                'discount_percentage' => $method->discount_percentage,
                'surcharge_percentage' => $method->surcharge_percentage,
                'charge' => $chargeCents === 0 ? null : [
                    'code' => 'PAYMENT-'.strtoupper($paymentMethod),
                    'name' => $method->name,
                    'category' => 'payment_method',
                    'amount_cents' => $chargeCents,
                    'source' => [
                        'type' => 'tariff_payment_method',
                        'tariff_payment_method_id' => $method->id,
                        'fixed_amount' => $method->amount,
                        'percentage' => $method->surcharge_percentage,
                    ],
                ],
            ];
        }

        return $this->configuredPaymentAdjustment($paymentMethod, $baseAfterDiscountCents);
    }

    /**
     * @return array{
     *     name: string,
     *     discount_cents: int,
     *     discount_percentage: string|null,
     *     surcharge_percentage: string|null,
     *     charge: array<string, mixed>|null
     * }
     */
    private function configuredPaymentAdjustment(string $paymentMethod, int $baseAfterDiscountCents): array
    {
        $methods = config('skyvip.pricing.payment_methods', []);
        $method = $methods[$paymentMethod] ?? null;

        if (! is_array($method)) {
            throw new InvalidArgumentException("Payment method [{$paymentMethod}] is not configured.");
        }

        $fixedCents = $this->moneyToCents((string) ($method['adjustment_amount'] ?? '0.00'));
        $percentage = $method['adjustment_percentage'] ?? null;
        $percentageCents = $percentage === null ? 0 : $this->percentageOf($baseAfterDiscountCents, (string) $percentage);
        $amountCents = $fixedCents + $percentageCents;

        return [
            'name' => $method['label'] ?? $paymentMethod,
            'discount_cents' => 0,
            'discount_percentage' => null,
            'surcharge_percentage' => $percentage === null ? null : (string) $percentage,
            'charge' => $amountCents === 0 ? null : [
                'code' => 'PAYMENT-'.strtoupper($paymentMethod),
                'name' => $method['label'] ?? $paymentMethod,
                'category' => 'payment_method',
                'amount_cents' => $amountCents,
                'source' => [
                    'type' => 'payment_method',
                    'payment_method' => $paymentMethod,
                    'fixed_amount' => $method['adjustment_amount'] ?? '0.00',
                    'percentage' => $percentage,
                ],
            ],
        ];
    }

    private function billingMinutes(int $flightMinutes, int $hobbsMinutes): int
    {
        return match ((string) config('skyvip.pricing.billing_minutes_source', 'flight')) {
            'hobbs' => $hobbsMinutes,
            default => $flightMinutes,
        };
    }

    private function hourlyAmount(string $hourlyRate, int $minutes): int
    {
        return intdiv(($this->moneyToCents($hourlyRate) * $minutes) + 30, 60);
    }

    private function minimumMinutes(string $minimumHours): int
    {
        return intdiv(($this->decimalToUnits($minimumHours, 2) * 60) + 50, 100);
    }

    private function percentageOf(int $amountCents, string $percentage): int
    {
        return intdiv(($amountCents * $this->decimalToUnits($percentage, 3)) + 50000, 100000);
    }

    private function moneyToCents(string $amount): int
    {
        return $this->decimalToUnits($amount, 2);
    }

    private function centsToMoney(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), abs($cents % 100));
    }

    private function unitsToDecimal(int $units, int $scale): string
    {
        return sprintf('%d.%0'.$scale.'d', intdiv($units, 10 ** $scale), abs($units % (10 ** $scale)));
    }

    private function decimalToUnits(string $amount, int $scale): int
    {
        $amount = trim($amount);

        if (! preg_match('/^\d+(\.\d{1,'.$scale.'})?$/', $amount)) {
            throw new InvalidArgumentException("Invalid decimal amount [{$amount}].");
        }

        [$whole, $decimal] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * (10 ** $scale)) + (int) str_pad($decimal, $scale, '0');
    }

    private function assertPositiveMinutes(int $minutes, string $field): void
    {
        if ($minutes <= 0) {
            throw new InvalidArgumentException("{$field} must be greater than zero.");
        }
    }
}
