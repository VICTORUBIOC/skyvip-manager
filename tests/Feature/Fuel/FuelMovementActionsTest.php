<?php

use App\Actions\Fuel\RecordFuelMovement;
use App\Enums\Access\RoleName;
use App\Enums\Fuel\FuelMovementType;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\FuelLocation;
use App\Models\User;
use App\ValueObjects\Fuel\FuelMovementData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('authorized users can record fuel ledger movements', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $location = fuelLedgerLocation();
    $aircraft = Aircraft::factory()->create();

    $movement = app(RecordFuelMovement::class)->handle($actor, new FuelMovementData(
        fuelLocationId: $location->id,
        type: FuelMovementType::Receipt,
        quantity: '125.50',
        occurredAt: CarbonImmutable::parse('2026-08-15 13:00:00'),
        aircraftId: $aircraft->id,
        unitCost: '4.2500',
        currency: 'USD',
        notes: 'Recepcion demo de combustible.',
    ));

    expect($movement->type)->toBe(FuelMovementType::Receipt)
        ->and($movement->quantity)->toBe('125.50')
        ->and($movement->unit_cost)->toBe('4.2500')
        ->and($movement->location->id)->toBe($location->id)
        ->and($movement->aircraft->id)->toBe($aircraft->id)
        ->and($movement->flight_id)->toBeNull();
});

test('fuel ledger movement rejects invalid quantities and currency', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(RecordFuelMovement::class)->handle($actor, new FuelMovementData(
        fuelLocationId: fuelLedgerLocation()->id,
        type: FuelMovementType::Receipt,
        quantity: '0.00',
        occurredAt: now(),
        currency: 'usd',
    ));
})->throws(InvalidArgumentException::class, 'Fuel quantity must be greater than zero.');

test('users without fuel permission cannot record fuel movements', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Pilot->value);

    app(RecordFuelMovement::class)->handle($actor, new FuelMovementData(
        fuelLocationId: fuelLedgerLocation()->id,
        type: FuelMovementType::Receipt,
        quantity: '10.00',
        occurredAt: now(),
    ));
})->throws(AuthorizationException::class);

function fuelLedgerLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'FUE'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo combustible',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque demo '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
