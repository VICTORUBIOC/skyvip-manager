<?php

namespace App\Actions\Fuel;

use App\Models\FuelMovement;
use App\Models\User;
use App\ValueObjects\DecimalQuantity;
use App\ValueObjects\Fuel\FuelMovementData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RecordFuelMovement
{
    public function handle(User $actor, FuelMovementData $data): FuelMovement
    {
        Gate::forUser($actor)->authorize('create', FuelMovement::class);

        $quantity = DecimalQuantity::fromString($data->quantity, 'Fuel quantity');

        if ($quantity->minorUnits === 0) {
            throw new InvalidArgumentException('Fuel quantity must be greater than zero.');
        }

        $this->assertCurrency($data->currency);
        $this->assertUnitCost($data->unitCost);

        return DB::transaction(fn (): FuelMovement => FuelMovement::query()
            ->create([
                'fuel_location_id' => $data->fuelLocationId,
                'flight_id' => $data->flightId,
                'aircraft_id' => $data->aircraftId,
                'type' => $data->type,
                'source' => null,
                'quantity' => $quantity->value,
                'unit_cost' => $data->unitCost,
                'currency' => $data->currency,
                'occurred_at' => $data->occurredAt,
                'notes' => $data->notes,
            ])
            ->refresh()
            ->load(['location', 'aircraft', 'flight']));
    }

    private function assertCurrency(string $currency): void
    {
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException('Fuel movement currency must be a three-letter ISO code.');
        }
    }

    private function assertUnitCost(?string $unitCost): void
    {
        if ($unitCost !== null && preg_match('/^\d{1,8}(\.\d{1,4})?$/', $unitCost) !== 1) {
            throw new InvalidArgumentException('Fuel movement unit cost must be a non-negative decimal with up to four decimals.');
        }
    }
}
