<?php

namespace App\Actions\Finance;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\FuelMovement;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordDirectFlightCosts
{
    /**
     * @return Collection<int, FlightFinancialEntry>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing(['parameters', 'fuelMovements']);

        $this->assertCurrency($this->currency());

        return DB::transaction(function () use ($flight): Collection {
            $entries = new Collection;

            $fuelEntry = $this->recordFuelCost($flight);
            if ($fuelEntry instanceof FlightFinancialEntry) {
                $entries->push($fuelEntry);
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
        $unitCost = DecimalQuantity::fromString(
            (string) config('skyvip.finance.direct_costs.fuel_unit_cost_usd', '0.00'),
            'Fuel unit cost',
        );

        if ($unitCost->minorUnits === 0) {
            return null;
        }

        $movement = $flight->fuelMovements
            ->first(fn (FuelMovement $movement): bool => $movement->source === config('skyvip.fuel.flight_consumption_source', 'flight_consumption'));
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
            'Costo directo demo combustible',
            $this->multiplyDecimalMoney($quantity, $unitCost),
            [
                'provisional' => true,
                'quantity' => $quantity->value,
                'unit_cost' => $unitCost->value,
                'movement_id' => $movement?->id,
            ],
        );
    }

    private function recordMaintenanceReserve(Flight $flight): ?FlightFinancialEntry
    {
        $rate = DecimalQuantity::fromString(
            (string) config('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd', '0.00'),
            'Maintenance reserve hourly rate',
        );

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
            'Reserva directa demo mantenimiento',
            $this->multiplyMinutesMoney($flightMinutes, $rate),
            [
                'provisional' => true,
                'flight_minutes' => $flightMinutes,
                'hourly_rate' => $rate->value,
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
