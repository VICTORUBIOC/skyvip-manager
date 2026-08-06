<?php

namespace App\Actions\Fuel;

use App\Models\FuelMovement;
use App\Models\User;
use App\Services\Fuel\FlightFuelConsumptionCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteFuelMovement
{
    public function __construct(private readonly FlightFuelConsumptionCalculator $fuelConsumption) {}

    public function handle(User $actor, FuelMovement $movement): void
    {
        Gate::forUser($actor)->authorize('delete', $movement);

        DB::transaction(function () use ($movement): void {
            $flight = $movement->flight;
            $movement->delete();

            if ($flight?->parameters?->fuel_before !== null && $flight->parameters?->fuel_after !== null) {
                $flight->parameters->forceFill([
                    'fuel_consumed' => $this->fuelConsumption->calculate($flight->refresh()->load('inFlightRefills'))->value,
                ])->save();
            }
        });
    }
}
