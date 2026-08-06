<?php

namespace App\Services\Finance;

use App\Enums\Finance\FinancialEntrySource;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\FuelMovement;
use App\ValueObjects\AircraftHourlyCost;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FlightOperationalReportQuery
{
    public function __construct(private readonly FlightCostingService $costing) {}

    /**
     * @return Collection<int, array<string, string|null>>
     */
    public function get(?string $dateFrom = null, ?string $dateTo = null, ?int $aircraftId = null): Collection
    {
        return Flight::query()
            ->with(['customer', 'student.customer', 'route', 'flightType', 'aircraft', 'parameters', 'quote', 'fuelMovements', 'financialEntries'])
            ->whereNotNull('operationally_closed_at')
            ->when($dateFrom, fn (Builder $query) => $query->whereDate('actual_departure_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $query) => $query->whereDate('actual_departure_at', '<=', $dateTo))
            ->when($aircraftId, fn (Builder $query) => $query->where('aircraft_id', $aircraftId))
            ->latest('operationally_closed_at')
            ->get()
            ->map(fn (Flight $flight): array => $this->row($flight));
    }

    /** @return array<string, string|null> */
    private function row(Flight $flight): array
    {
        $parameters = $flight->parameters;
        $flightMinutes = $parameters?->flight_minutes;
        $fuelMovement = $flight->fuelMovements->first(fn (FuelMovement $movement): bool => $movement->source === config('skyvip.fuel.flight_consumption_source', 'flight_consumption'));
        $fuelUnitCost = $fuelMovement?->unit_cost
            ?? $flight->aircraft?->fuel_unit_cost
            ?? config('skyvip.finance.direct_costs.fuel_unit_cost_usd');
        $fuelCost = $this->entryAmount($flight, FinancialEntrySource::FuelConsumption) ?? $fuelMovement?->total_cost;
        $aircraftCost = $this->entryAmount($flight, FinancialEntrySource::MaintenanceReserve)
            ?? $this->aircraftCost($flight, $flightMinutes);
        $aircraftHourlyCost = data_get(
            $flight->financialEntries->first(fn (FlightFinancialEntry $entry): bool => $entry->source === FinancialEntrySource::MaintenanceReserve)?->snapshot,
            'hourly_rate',
        ) ?? $flight->aircraft?->aircraft_hourly_cost
            ?? config('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd');
        $totalCost = $fuelCost !== null && $aircraftCost !== null ? $this->addMoney($fuelCost, $aircraftCost) : null;
        $realHourlyCost = $totalCost !== null && $flightMinutes !== null && $flightMinutes > 0 ? $this->perHour($totalCost, $flightMinutes) : null;
        $estimatedHourlyCost = data_get($flight->quote?->pricing_snapshot, 'rate.hourly_rate');
        $costing = $this->costing->summary($flight);

        return [
            'client' => $flight->student?->displayName() ?? $flight->customer?->displayName() ?? 'Vuelo interno',
            'route' => $flight->route?->name ?? 'Pendiente', 'flight_type' => $flight->flightType?->name ?? 'Pendiente',
            'aircraft' => $flight->aircraft?->registration ?? 'Pendiente',
            'fuel_unit_cost' => $this->decimal($fuelUnitCost),
            'aircraft_hourly_cost' => $this->decimal($aircraftHourlyCost),
            'date' => ($flight->actual_departure_at ?? $flight->scheduled_departure_at)?->timezone('America/Guayaquil')->format('d/m/Y'),
            'hobbs_start' => $parameters?->hobbs_start, 'flight_start' => $parameters?->flight_start,
            'hobbs_end' => $parameters?->hobbs_end, 'flight_end' => $parameters?->flight_end,
            'hobbs_flight' => $parameters?->hobbs_minutes !== null ? $this->hours($parameters->hobbs_minutes) : null,
            'flight_flight' => $flightMinutes !== null ? $this->hours($flightMinutes) : null,
            'fuel_departure' => $parameters?->fuel_before, 'fuel_arrival' => $parameters?->fuel_after, 'fuel_consumed' => $parameters?->fuel_consumed,
            'fuel_cost' => $this->decimal($fuelCost), 'aircraft_cost' => $this->decimal($aircraftCost), 'total_cost' => $this->decimal($totalCost),
            'real_hourly_cost' => $this->decimal($realHourlyCost), 'estimated_hourly_cost' => $this->decimal(is_string($estimatedHourlyCost) ? $estimatedHourlyCost : null),
            'deviation' => $this->deviation($estimatedHourlyCost, $realHourlyCost),
            'estimated_cost' => $costing['estimated_cost'],
            'real_cost' => $costing['real_cost'],
            'cost_deviation' => $costing['deviation_amount'],
            'cost_deviation_percentage' => $costing['deviation_percentage'],
            'cost_deviation_status' => $costing['is_over_estimate'] ? 'danger' : 'success',
            'cost_deviation_label' => $costing['is_over_estimate'] ? 'Sobre estimado' : 'En o bajo estimado',
            'collected_amount' => $costing['collected_amount'],
            'operating_margin' => $costing['operating_margin'],
        ];
    }

    private function entryAmount(Flight $flight, FinancialEntrySource $source): ?string
    {
        return $flight->financialEntries->first(fn (FlightFinancialEntry $entry): bool => $entry->source === $source)?->amount;
    }

    private function aircraftCost(Flight $flight, ?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }
        $rateValue = $flight->aircraft?->aircraft_hourly_cost
            ?? config('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd');
        if (! is_string($rateValue)) {
            return null;
        }

        $rate = AircraftHourlyCost::fromString($rateValue);

        return DecimalQuantity::fromMinorUnits(intdiv(($rate->tenThousandths * $minutes) + 3000, 6000))->value;
    }

    private function addMoney(string $first, string $second): string
    {
        return DecimalQuantity::fromMinorUnits(
            $this->money($first, 'Fuel cost')->minorUnits + $this->money($second, 'Aircraft cost')->minorUnits,
        )->value;
    }

    private function perHour(string $amount, int $minutes): string
    {
        return DecimalQuantity::fromMinorUnits(intdiv((DecimalQuantity::fromString($amount, 'Operation cost')->minorUnits * 60) + intdiv($minutes, 2), $minutes))->value;
    }

    private function deviation(mixed $estimated, ?string $real): ?string
    {
        if (! is_string($estimated) || $real === null) {
            return null;
        }

        return $this->formatSignedMoney(DecimalQuantity::fromString($estimated, 'Estimated cost')->minorUnits - DecimalQuantity::fromString($real, 'Real cost')->minorUnits);
    }

    private function hours(int $minutes): string
    {
        $hundredths = intdiv((($minutes % 60) * 100) + 30, 60);

        return (intdiv($minutes, 60) + intdiv($hundredths, 100)).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    private function decimal(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            return $this->money($value, 'Report value')->value;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function money(string $value, string $label): DecimalQuantity
    {
        if (preg_match('/^(\d{1,8})(?:\.(\d{1,4}))?$/', $value, $matches) !== 1) {
            throw new \InvalidArgumentException("{$label} must be a non-negative decimal with up to four decimals.");
        }

        $tenThousandths = (int) str_pad($matches[2] ?? '', 4, '0');
        $minorUnits = ((int) $matches[1] * 100) + intdiv($tenThousandths + 50, 100);

        return DecimalQuantity::fromMinorUnits($minorUnits);
    }

    private function formatSignedMoney(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
