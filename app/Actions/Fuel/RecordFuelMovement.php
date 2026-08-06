<?php

namespace App\Actions\Fuel;

use App\Enums\Fuel\FuelMovementType;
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
        if (in_array($data->type, [FuelMovementType::Accreditation, FuelMovementType::Supply, FuelMovementType::InFlightRefill], true)) {
            return app(SaveFuelMovement::class)->handle($actor, $data);
        }

        Gate::forUser($actor)->authorize('create', FuelMovement::class);
        $quantity = DecimalQuantity::fromString($data->quantity, 'Fuel quantity');

        if ($quantity->minorUnits === 0) {
            throw new InvalidArgumentException('Fuel quantity must be greater than zero.');
        }

        if (preg_match('/^[A-Z]{3}$/', $data->currency) !== 1) {
            throw new InvalidArgumentException('Fuel movement currency must be a three-letter ISO code.');
        }

        return DB::transaction(fn (): FuelMovement => FuelMovement::query()->create([
            'fuel_location_id' => $data->fuelLocationId, 'flight_id' => $data->flightId, 'aircraft_id' => $data->aircraftId,
            'type' => $data->type, 'source' => null, 'quantity' => $quantity->value, 'unit_cost' => $data->unitCost,
            'reference_number' => $data->referenceNumber,
            'currency' => $data->currency, 'occurred_at' => $data->occurredAt, 'movement_date' => $data->movementDate ?? $data->occurredAt->toDateString(),
            'notes' => $data->notes, 'created_by' => $actor->id,
        ])->refresh()->load(['location', 'aircraft', 'flight', 'createdBy']));
    }
}
