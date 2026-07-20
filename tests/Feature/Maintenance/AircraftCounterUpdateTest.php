<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Maintenance\UpdateAircraftCountersFromFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;

test('operational closure updates aircraft counters once from recorded ends', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight, $aircraft] = aircraftCounterReadyFlight(
        aircraftCounters: ['current_hobbs_hours' => '100.00', 'current_flight_hours' => '70.00'],
    );

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre con contadores.');

    expect($closed->status)->toBe(FlightStatus::OperationallyClosed)
        ->and($aircraft->refresh()->current_hobbs_hours)->toBe('121.20')
        ->and($aircraft->current_flight_hours)->toBe('80.90');

    app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento con contadores.');

    expect($aircraft->refresh()->current_hobbs_hours)->toBe('121.20')
        ->and($aircraft->current_flight_hours)->toBe('80.90')
        ->and($closed->statusHistory()->count())->toBe(1);
});

test('aircraft counter update keeps hobbs and flight separated without decreasing counters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [, $flight, $aircraft] = aircraftCounterReadyFlight(
        aircraftCounters: ['current_hobbs_hours' => '200.00', 'current_flight_hours' => '70.00'],
    );

    app(UpdateAircraftCountersFromFlight::class)->handle($flight);

    expect($aircraft->refresh()->current_hobbs_hours)->toBe('200.00')
        ->and($aircraft->current_flight_hours)->toBe('80.90');

    app(UpdateAircraftCountersFromFlight::class)->handle($flight->refresh());

    expect($aircraft->refresh()->current_hobbs_hours)->toBe('200.00')
        ->and($aircraft->current_flight_hours)->toBe('80.90');
});

test('aircraft counter update requires recorded counters', function () {
    $flight = Flight::factory()->create();

    app(UpdateAircraftCountersFromFlight::class)->handle($flight);
})->throws(InvalidArgumentException::class, 'Recorded flight counters are required before aircraft counters update.');

function aircraftCounterReadyFlight(array $aircraftCounters = []): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $aircraft = Aircraft::factory()->create($aircraftCounters);
    $flight = Flight::factory()->create([
        'aircraft_id' => $aircraft->id,
        'status' => FlightStatus::PostFlight,
    ]);
    aircraftCounterFuelLocation();

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($actor, $flight->refresh());
    completeDemoChecklistForFlight($actor, $flight->refresh());

    return [$actor, $flight->refresh(), $aircraft->refresh()];
}

function aircraftCounterFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'ACU'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo contadores',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque contadores '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
