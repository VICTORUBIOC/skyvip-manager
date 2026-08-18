<?php

namespace App\Services\Finance;

use App\Enums\Fuel\FuelMovementType;
use App\Models\Flight;
use App\Models\FlightOperationalExpense;
use App\Models\FlightWaitingTime;
use App\Models\FuelMovement;
use App\ValueObjects\DecimalQuantity;

class FlightCostingService
{
    /** @return array<string, string|bool|null> */
    public function summary(Flight $flight): array
    {
        $flight->loadMissing(['aircraft', 'parameters', 'quote.associatedCosts', 'quote.collectionPayments', 'waitingTimes', 'operationalExpenses', 'inFlightRefills', 'fuelMovements', 'collectionPayments']);
        $hourlyRate = (string) data_get($flight->quote?->pricing_snapshot, 'operational_costing.hourly_cost', $flight->aircraft?->aircraft_hourly_cost ?? '0.0000');
        $estimatedMinutes = (int) ($flight->quote?->quoted_flight_minutes ?? 0);
        $realMinutes = (int) ($flight->parameters?->flight_minutes ?? 0);
        $estimatedAdditional = $this->quoteInternalCosts($flight);
        $refillCosts = $this->inFlightRefillCosts($flight);
        $fuelConsumptionCost = $this->fuelConsumptionCost($flight);
        $realAdditional = $this->realAdditionalCosts($flight, $refillCosts) + $fuelConsumptionCost;
        $estimated = $this->historicalEstimatedCost($flight)
            ?? ($this->minutesAtRate($estimatedMinutes, $hourlyRate) + $estimatedAdditional);
        $real = $this->minutesAtRate($realMinutes, $hourlyRate) + $realAdditional;
        $deviation = $real - $estimated;
        $payments = $flight->collectionPayments->merge($flight->quote?->collectionPayments ?? collect())->unique('id')->where('status', 'valid')
            ->sum(fn ($payment): int => DecimalQuantity::fromString((string) $payment->amount, 'Cobro')->minorUnits);

        return [
            'hourly_cost' => $this->money($this->rateToCents($hourlyRate)),
            'estimated_cost' => $this->money($estimated),
            'real_cost' => $this->money($real),
            'deviation_amount' => $this->money($deviation),
            'deviation_percentage' => $estimated === 0 ? null : $this->percentage($deviation, $estimated),
            'real_cost_per_hour' => $realMinutes === 0 ? null : $this->money(intdiv(($real * 60) + intdiv($realMinutes, 2), $realMinutes)),
            'collected_amount' => $this->money($payments),
            'operating_margin' => $this->money($payments - $real),
            'is_over_estimate' => $real > $estimated,
            'estimated_additional_cost' => $this->money($estimatedAdditional),
            'real_additional_cost' => $this->money($realAdditional),
            'additional_refill_cost' => $this->money($refillCosts),
        ];
    }

    private function quoteInternalCosts(Flight $flight): int
    {
        $costs = $flight->quote?->associatedCosts;

        if ($costs === null) {
            return 0;
        }

        return $costs
            ->where('is_internal_cost', true)
            ->sum(fn ($cost): int => DecimalQuantity::fromString((string) $cost->total_amount, 'Costo estimado')->minorUnits);
    }

    private function realAdditionalCosts(Flight $flight, int $refillCosts): int
    {
        $waiting = $flight->waitingTimes->where('is_internal_cost', true)
            ->sum(fn (FlightWaitingTime $item): int => DecimalQuantity::fromString((string) $item->total_amount, 'Espera')->minorUnits);
        $expenses = $flight->operationalExpenses
            ->filter(fn (FlightOperationalExpense $item): bool => $item->is_internal_cost && ! $item->is_included)
            ->sum(fn (FlightOperationalExpense $item): int => DecimalQuantity::fromString((string) $item->total_amount, 'Gasto operativo')->minorUnits);
        return $waiting + $expenses + $refillCosts;
    }

    private function inFlightRefillCosts(Flight $flight): int
    {
        return $flight->inFlightRefills
            ->sum(fn (FuelMovement $item): int => $this->costToCents((string) ($item->total_cost ?? '0.0000')));
    }

    private function fuelConsumptionCost(Flight $flight): int
    {
        $movement = $flight->fuelMovements
            ->first(fn (FuelMovement $item): bool => $item->source === config('skyvip.fuel.flight_consumption_source', 'flight_consumption'));

        return $movement instanceof FuelMovement
            ? $this->costToCents((string) ($movement->total_cost ?? '0.0000'))
            : 0;
    }

    private function historicalEstimatedCost(Flight $flight): ?int
    {
        $value = data_get($flight->quote?->pricing_snapshot, 'historical_cost_variation.estimated_cost');

        if (! is_string($value) || preg_match('/^\d{1,8}(?:\.\d{1,4})?$/', $value) !== 1) {
            return null;
        }

        return $this->costToCents($value);
    }

    private function minutesAtRate(int $minutes, string $rate): int
    {
        if ($minutes <= 0) {
            return 0;
        }

        return intdiv(($minutes * $this->rateToCents($rate)) + 30, 60);
    }

    private function rateToCents(string $rate): int
    {
        if (preg_match('/^(\d{1,8})(?:\.(\d{1,4}))?$/', $rate, $matches) !== 1) {
            return 0;
        }

        return intdiv((((int) $matches[1] * 10000) + (int) str_pad($matches[2] ?? '', 4, '0')) + 50, 100);
    }

    private function costToCents(string $cost): int
    {
        if (preg_match('/^(\d{1,8})(?:\.(\d{1,4}))?$/', $cost, $matches) !== 1) {
            return 0;
        }

        return intdiv((((int) $matches[1] * 10000) + (int) str_pad($matches[2] ?? '', 4, '0')) + 50, 100);
    }

    private function money(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function percentage(int $value, int $base): string
    {
        $hundredths = intdiv(($value * 10000) + ($base > 0 ? intdiv($base, 2) : 0), $base);

        return $this->money($hundredths);
    }
}
