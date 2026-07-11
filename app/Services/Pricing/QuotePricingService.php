<?php

namespace App\Services\Pricing;

use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use App\ValueObjects\Pricing\QuotePrice;
use App\ValueObjects\Pricing\QuotePricingInput;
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

        $flightMinutes = $input->flightMinutes ?? $estimate->estimated_flight_minutes;
        $hobbsMinutes = $input->hobbsMinutes ?? $estimate->estimated_hobbs_minutes ?? $flightMinutes;
        $this->assertPositiveMinutes($flightMinutes, 'flightMinutes');
        $this->assertPositiveMinutes($hobbsMinutes, 'hobbsMinutes');

        $chargeableMinutes = max(
            $this->billingMinutes($flightMinutes, $hobbsMinutes),
            $this->minimumMinutes((string) $rate->minimum_hours),
        );

        $baseCents = $this->hourlyAmount((string) $rate->hourly_rate, $chargeableMinutes);
        $discountCents = $this->moneyToCents($input->discountAmount);

        if ($discountCents > $baseCents) {
            throw new InvalidArgumentException('Quote discount cannot be greater than the base amount.');
        }

        $surchargeCharges = $this->surchargeCharges($tariff, $input->surchargeCodes, $baseCents - $discountCents);
        $paymentCharge = $this->paymentCharge($input->paymentMethod, $baseCents - $discountCents);
        $charges = array_values(array_filter([...$surchargeCharges, $paymentCharge]));
        $surchargeCents = array_sum(array_column($charges, 'amount_cents'));

        $taxPercentage = $input->taxPercentage ?? (string) config('skyvip.pricing.tax_percentage', '0.000');
        $taxableCents = $baseCents - $discountCents + $surchargeCents;
        $taxCents = $this->percentageOf($taxableCents, $taxPercentage);
        $totalCents = $taxableCents + $taxCents;

        $currency = $rate->currency ?: $tariff->currency ?: (string) config('skyvip.pricing.currency', 'USD');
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
            'rule' => 'Configuracion demo provisional; no define reglas finales de IVA, recargos o forma de pago.',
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
            'payment_method' => $input->paymentMethod,
            'discount' => $this->centsToMoney($discountCents),
            'tax' => [
                'percentage' => $taxPercentage,
                'amount' => $this->centsToMoney($taxCents),
            ],
            'surcharges' => $snapshotCharges,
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
            snapshot: $snapshot,
        );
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

    private function routeEstimate(TariffVersion $tariff, int $aircraftId, int $routeId): AircraftRouteEstimate
    {
        $estimate = AircraftRouteEstimate::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('aircraft_id', $aircraftId)
            ->where('route_id', $routeId)
            ->first();

        if ($estimate instanceof AircraftRouteEstimate) {
            return $estimate;
        }

        throw new RuntimeException('No route estimate is configured for the selected aircraft and route.');
    }

    /**
     * @param  list<string>|null  $codes
     * @return list<array<string, mixed>>
     */
    private function surchargeCharges(TariffVersion $tariff, ?array $codes, int $baseAfterDiscountCents): array
    {
        $query = TariffSurcharge::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('is_active', true)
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
     * @return array<string, mixed>|null
     */
    private function paymentCharge(string $paymentMethod, int $baseAfterDiscountCents): ?array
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

        if ($amountCents === 0) {
            return null;
        }

        return [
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
