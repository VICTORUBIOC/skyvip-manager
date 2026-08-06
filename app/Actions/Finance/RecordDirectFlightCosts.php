<?php

namespace App\Actions\Finance;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\FuelMovement;
use App\Services\Finance\FuelCostCalculator;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordDirectFlightCosts
{
    public function __construct(private readonly FuelCostCalculator $fuelCosts) {}

    /**
     * @return Collection<int, FlightFinancialEntry>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing(['aircraft', 'parameters', 'fuelMovements', 'inFlightRefills']);

        $this->assertCurrency($this->currency());

        return DB::transaction(function () use ($flight): Collection {
            $entries = new Collection;

            $fuelEntry = $this->recordFuelCost($flight);
            if ($fuelEntry instanceof FlightFinancialEntry) {
                $entries->push($fuelEntry);
            }

            $refillEntry = $this->recordInFlightRefillCost($flight);
            if ($refillEntry instanceof FlightFinancialEntry) {
                $entries->push($refillEntry);
            }

            $maintenanceReserveEntry = $this->recordMaintenanceReserve($flight);
            if ($maintenanceReserveEntry instanceof FlightFinancialEntry) {
                $entries->push($maintenanceReserveEntry);
            }

            return $entries;
        });
    }

    private function recordFuelCost(Flight $flight): ?FlightFinancialEntry
    {
        $movement = $flight->fuelMovements
            ->first(fn (FuelMovement $movement): bool => $movement->source === config('skyvip.fuel.flight_consumption_source', 'flight_consumption'));
        $unitCost = $movement?->unit_cost === null
            ? $this->fuelCosts->unitCost($flight->aircraft)
            : DecimalQuantity::fromString((string) $movement->unit_cost, 'Flight fuel unit cost');

        if ($unitCost->minorUnits === 0) {
            return null;
        }

        $quantityValue = $movement?->quantity ?? $flight->parameters?->fuel_consumed;

        if ($quantityValue === null) {
            return null;
        }

        $quantity = DecimalQuantity::fromString((string) $quantityValue, 'Fuel consumed');

        if ($quantity->minorUnits === 0) {
            return null;
        }

        return $this->upsertEntry(
            $flight,
            FinancialEntrySource::FuelConsumption,
            'Costo directo combustible',
            $this->fuelCosts->total($quantity, $unitCost)->value,
            [
                'provisional' => true,
                'quantity' => $quantity->value,
                'unit_cost' => $unitCost->value,
                'movement_id' => $movement?->id,
                'aircraft_id' => $flight->aircraft_id,
            ],
        );
    }

    private function recordMaintenanceReserve(Flight $flight): ?FlightFinancialEntry
    {
        $rate = $this->aircraftHourlyCost($flight);

        if ($rate->minorUnits === 0 || $flight->parameters?->flight_minutes === null) {
            return null;
        }

        $flightMinutes = (int) $flight->parameters->flight_minutes;

        if ($flightMinutes === 0) {
            return null;
        }

        return $this->upsertEntry(
            $flight,
            FinancialEntrySource::MaintenanceReserve,
            'Reserva directa mantenimiento',
            $this->multiplyMinutesMoney($flightMinutes, $rate),
            [
                'provisional' => true,
                'flight_minutes' => $flightMinutes,
                'hourly_rate' => $rate->value,
                'aircraft_id' => $flight->aircraft_id,
            ],
        );
    }

    private function recordInFlightRefillCost(Flight $flight): ?FlightFinancialEntry
    {
        $refills = $flight->inFlightRefills;
        if ($refills->isEmpty()) {
            return null;
        }

        $minor = $refills->sum(fn (FuelMovement $movement): int => $this->costToMinorUnits((string) ($movement->total_cost ?? '0.0000')));
        if ($minor === 0) {
            return null;
        }

        return $this->upsertEntry(
            $flight,
            FinancialEntrySource::InFlightRefills,
            'Costo de refills durante el itinerario',
            DecimalQuantity::fromMinorUnits($minor)->value,
            [
                'provisional' => false,
                'movement_ids' => $refills->pluck('id')->all(),
                'aircraft_id' => $flight->aircraft_id,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function upsertEntry(
        Flight $flight,
        FinancialEntrySource $source,
        string $description,
        string $amount,
        array $snapshot,
    ): FlightFinancialEntry {
        return FlightFinancialEntry::query()
            ->updateOrCreate(
                [
                    'flight_id' => $flight->id,
                    'category' => FinancialCategory::DirectCost->value,
                    'source' => $source->value,
                ],
                [
                    'description' => $description,
                    'amount' => $amount,
                    'currency' => $this->currency(),
                    'snapshot' => array_merge($snapshot, [
                        'source' => $source->value,
                        'currency' => $this->currency(),
                    ]),
                ],
            )
            ->refresh()
            ->load(['flight']);
    }

    private function multiplyDecimalMoney(DecimalQuantity $quantity, DecimalQuantity $unitCost): string
    {
        return DecimalQuantity::fromMinorUnits(intdiv(($quantity->minorUnits * $unitCost->minorUnits) + 50, 100))->value;
    }

    private function multiplyMinutesMoney(int $minutes, DecimalQuantity $hourlyRate): string
    {
        return DecimalQuantity::fromMinorUnits(intdiv(($minutes * $hourlyRate->minorUnits) + 30, 60))->value;
    }

    private function costToMinorUnits(string $value): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,4}))?$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('El costo del refill debe ser un decimal no negativo.');
        }

        $fraction = str_pad($matches[2] ?? '', 4, '0');
        $tenThousandths = ((int) $matches[1] * 10000) + (int) $fraction;

        return intdiv($tenThousandths + 50, 100);
    }

    private function aircraftHourlyCost(Flight $flight): DecimalQuantity
    {
        return DecimalQuantity::fromString(
            (string) ($flight->aircraft?->aircraft_hourly_cost
                ?? config('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd', '0.00')),
            'Aircraft hourly cost',
        );
    }

    private function currency(): string
    {
        return (string) config('skyvip.finance.currency', 'USD');
    }

    private function assertCurrency(string $currency): void
    {
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException('Finance currency must be a three-letter ISO code.');
        }
    }
}
