<?php

namespace App\Actions\Fuel;

use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Models\Flight;
use App\Models\FuelMovement;
use App\Models\User;
use App\Services\Fuel\FlightFuelConsumptionCalculator;
use App\ValueObjects\DecimalQuantity;
use App\ValueObjects\Fuel\FuelMovementData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaveFuelMovement
{
    public function __construct(private readonly FlightFuelConsumptionCalculator $fuelConsumption) {}

    public function handle(User $actor, FuelMovementData $data, ?FuelMovement $movement = null): FuelMovement
    {
        Gate::forUser($actor)->authorize($movement instanceof FuelMovement ? 'update' : 'create', $movement ?? FuelMovement::class);

        $quantity = DecimalQuantity::fromString($data->quantity, 'Fuel gallons');
        $this->assertUnitCost($data->unitCost);
        $flight = $this->validateRelations($data);
        if ($flight !== null && in_array($flight->status, [FlightStatus::OperationallyClosed, FlightStatus::Closed], true)) {
            throw new InvalidArgumentException('No se pueden modificar movimientos de combustible de un vuelo cerrado.');
        }
        $movementDate = $data->movementDate ?? $data->occurredAt->toDateString();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $movementDate) !== 1) {
            throw new InvalidArgumentException('Fuel movement date must be a valid calendar date.');
        }

        return DB::transaction(function () use ($actor, $data, $movement, $quantity, $flight, $movementDate): FuelMovement {
            $attributes = [
                'fuel_location_id' => $data->fuelLocationId,
                'flight_id' => $flight?->id,
                'aircraft_id' => $flight?->aircraft_id,
                'type' => $data->type,
                'source' => null,
                'quantity' => $quantity->value,
                'unit_cost' => $data->unitCost,
                'total_cost' => $this->totalCost($quantity->value, $data->unitCost),
                'reference_number' => $data->referenceNumber,
                'currency' => 'USD',
                'movement_date' => $movementDate,
                'occurred_at' => $data->occurredAt,
                'notes' => $data->notes,
            ];

            $record = $movement instanceof FuelMovement
                ? tap($movement)->forceFill($attributes)->save()
                : FuelMovement::query()->create([...$attributes, 'created_by' => $actor->id]);

            $this->syncFlightFuelConsumption($flight);

            return $record->refresh()->load(['location', 'aircraft', 'flight', 'createdBy']);
        });
    }

    private function validateRelations(FuelMovementData $data): ?Flight
    {
        if ($data->type === FuelMovementType::Accreditation) {
            if ($data->flightId !== null || $data->aircraftId !== null) {
                throw new InvalidArgumentException('An accreditation cannot be linked to a flight or aircraft.');
            }

            return null;
        }

        if (! in_array($data->type, [FuelMovementType::Supply, FuelMovementType::InFlightRefill], true)) {
            return $this->legacyFlight($data);
        }

        if ($data->flightId === null) {
            throw new InvalidArgumentException('El abastecimiento o refill debe estar vinculado a un vuelo.');
        }

        $flight = Flight::query()->findOrFail($data->flightId);

        if ($data->aircraftId !== null && $data->aircraftId !== $flight->aircraft_id) {
            throw new InvalidArgumentException('The supplied aircraft must match the flight aircraft.');
        }

        return $flight;
    }

    private function syncFlightFuelConsumption(?Flight $flight): void
    {
        if ($flight === null || $flight->parameters?->fuel_before === null || $flight->parameters?->fuel_after === null) {
            return;
        }

        $flight->parameters->forceFill([
            'fuel_consumed' => $this->fuelConsumption->calculate($flight->refresh()->load('inFlightRefills'))->value,
        ])->save();
    }

    private function legacyFlight(FuelMovementData $data): ?Flight
    {
        if ($data->flightId === null) {
            return null;
        }

        $flight = Flight::query()->findOrFail($data->flightId);

        if ($data->aircraftId !== null && $data->aircraftId !== $flight->aircraft_id) {
            throw new InvalidArgumentException('The supplied aircraft must match the flight aircraft.');
        }

        return $flight;
    }

    private function assertUnitCost(?string $unitCost): void
    {
        if ($unitCost === null || preg_match('/^\d{1,6}(\.\d{1,4})?$/', $unitCost) !== 1) {
            throw new InvalidArgumentException('Fuel unit cost is required and must be a non-negative decimal with up to four decimals.');
        }
    }

    private function totalCost(string $gallons, string $unitCost): string
    {
        [$gallonsWhole, $gallonsFraction] = array_pad(explode('.', $gallons, 2), 2, '');
        [$costWhole, $costFraction] = array_pad(explode('.', $unitCost, 2), 2, '');
        $gallonsMinor = ((int) $gallonsWhole * 100) + (int) str_pad($gallonsFraction, 2, '0');
        $costMinor = ((int) $costWhole * 10000) + (int) str_pad($costFraction, 4, '0');
        $roundedMinor = intdiv(($gallonsMinor * $costMinor) + 50, 100);

        return sprintf('%d.%04d', intdiv($roundedMinor, 10000), $roundedMinor % 10000);
    }
}
