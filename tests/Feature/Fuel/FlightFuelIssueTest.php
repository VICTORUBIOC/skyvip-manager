<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Fuel\IssueFuelForFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;

test('operational closure issues flight fuel consumption once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight, $location] = fuelIssueReadyFlight();

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre con combustible.');

    $movement = $closed->fuelMovements()->first();

    expect($movement)->not->toBeNull()
        ->and($movement->fuel_location_id)->toBe($location->id)
        ->and($movement->aircraft_id)->toBe($flight->aircraft_id)
        ->and($movement->type)->toBe(FuelMovementType::Issue)
        ->and($movement->source)->toBe('flight_consumption')
        ->and($movement->quantity)->toBe('18.25');

    app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento con combustible.');

    expect($flight->fuelMovements()->where('source', 'flight_consumption')->count())->toBe(1);
});

test('flight fuel issue action is idempotent and skips zero consumption', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = fuelIssueReadyFlight(fuelBefore: '20.00', fuelAfter: '20.00');

    expect(app(IssueFuelForFlight::class)->handle($actor, $flight))->toBeNull();
    expect($flight->fuelMovements()->count())->toBe(0);
});

test('flight fuel issue requires an active fuel location', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight, $location] = fuelIssueReadyFlight();
    $location->forceFill(['is_active' => false])->save();

    app(IssueFuelForFlight::class)->handle($actor, $flight);
})->throws(InvalidArgumentException::class, 'Active fuel location is required before fuel movement.');

function fuelIssueReadyFlight(string $fuelBefore = '60.50', string $fuelAfter = '42.25'): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $flight = Flight::factory()->create(['status' => FlightStatus::PostFlight]);
    $location = fuelIssueLocation();

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: $fuelBefore,
        fuelAfter: $fuelAfter,
    ));
    app(CalculateFlightParameters::class)->handle($actor, $flight->refresh());
    completeDemoChecklistForFlight($actor, $flight->refresh());

    return [$actor, $flight->refresh(), $location];
}

function fuelIssueLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'FIL'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo emision',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque emision demo '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
