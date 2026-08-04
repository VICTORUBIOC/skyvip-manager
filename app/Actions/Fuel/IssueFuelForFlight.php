<?php

namespace App\Actions\Fuel;

use App\Enums\Fuel\FuelMovementType;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\User;
use App\Services\Finance\FuelCostCalculator;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class IssueFuelForFlight
{
    public function __construct(private readonly FuelCostCalculator $fuelCosts) {}

    public function handle(User $actor, Flight $flight): ?FuelMovement
    {
        if (! Gate::forUser($actor)->check('create', FuelMovement::class)) {
            Gate::forUser($actor)->authorize('operationallyClose', $flight);
        }

        $flight->loadMissing(['aircraft', 'parameters']);

        if ($flight->parameters?->fuel_consumed === null) {
            throw new InvalidArgumentException('Calculated fuel consumption is required before fuel movement.');
        }

        $quantity = DecimalQuantity::fromString((string) $flight->parameters->fuel_consumed, 'Flight fuel consumed');

        if ($quantity->minorUnits === 0) {
            return null;
        }

        return DB::transaction(function () use ($flight, $quantity): FuelMovement {
            $source = config('skyvip.fuel.flight_consumption_source', 'flight_consumption');

            $existing = FuelMovement::query()
                ->where('flight_id', $flight->id)
                ->where('source', $source)
                ->first();

            if ($existing instanceof FuelMovement) {
                return $existing->refresh()->load(['location', 'aircraft', 'flight']);
            }

            $location = $this->defaultLocation();
            $unitCost = $this->fuelCosts->unitCost($flight->aircraft);
            $totalCost = $this->fuelCosts->total($quantity, $unitCost);

            return FuelMovement::query()
                ->create([
                    'fuel_location_id' => $location->id,
                    'flight_id' => $flight->id,
                    'aircraft_id' => $flight->aircraft_id,
                    'type' => FuelMovementType::Issue,
                    'source' => $source,
                    'quantity' => $quantity->value,
                    'unit_cost' => $unitCost->value,
                    'total_cost' => $totalCost->value,
                    'currency' => 'USD',
                    'movement_date' => ($flight->actual_arrival_at ?? $flight->operationally_closed_at ?? now())->toDateString(),
                    'occurred_at' => $flight->actual_arrival_at ?? $flight->operationally_closed_at ?? now(),
                    'notes' => 'Consumo generado automaticamente al cierre operacional.',
                ])
                ->refresh()
                ->load(['location', 'aircraft', 'flight']);
        });
    }

    private function defaultLocation(): FuelLocation
    {
        $strategy = config('skyvip.fuel.default_location_strategy', 'first_active');

        if ($strategy !== 'first_active') {
            throw new InvalidArgumentException('Invalid fuel default location strategy.');
        }

        $location = FuelLocation::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $location instanceof FuelLocation) {
            throw new InvalidArgumentException('Active fuel location is required before fuel movement.');
        }

        return $location;
    }
}
