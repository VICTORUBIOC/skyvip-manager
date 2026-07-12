<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Maintenance\GenerateMaintenanceEventsForFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceCounterBasis;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\MaintenanceRule;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

test('operational closure generates configured maintenance events once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight, $aircraft] = maintenanceEventReadyFlight();

    MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'name' => 'Inspeccion Hobbs demo',
        'counter_basis' => MaintenanceCounterBasis::Hobbs,
        'interval_hours' => '10.00',
        'blocks_aircraft' => false,
        'is_active' => true,
    ]);
    MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'name' => 'Bloqueo Flight demo',
        'counter_basis' => MaintenanceCounterBasis::Flight,
        'interval_hours' => '5.00',
        'blocks_aircraft' => true,
        'is_active' => true,
    ]);

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre con mantenimiento.');

    $events = $aircraft->maintenanceEvents()->orderBy('id')->get();

    expect($events)->toHaveCount(2)
        ->and($events[0]->status)->toBe(MaintenanceEventStatus::Open)
        ->and($events[0]->due_hobbs_hours)->toBe('131.20')
        ->and($events[0]->due_flight_hours)->toBeNull()
        ->and($events[1]->title)->toContain('Bloqueo demo mantenimiento')
        ->and($events[1]->due_flight_hours)->toBe('85.90');

    app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento mantenimiento.');

    expect($aircraft->maintenanceEvents()->count())->toBe(2);
});

test('maintenance event generation updates one open event per configured rule', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [, $flight, $aircraft] = maintenanceEventReadyFlight();
    $rule = MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'name' => 'Calendario demo',
        'interval_days' => 7,
        'blocks_aircraft' => false,
        'is_active' => true,
    ]);

    $first = app(GenerateMaintenanceEventsForFlight::class)->handle($flight);
    $second = app(GenerateMaintenanceEventsForFlight::class)->handle($flight->refresh());

    expect($first)->toHaveCount(1)
        ->and($second)->toHaveCount(1)
        ->and($aircraft->maintenanceEvents()->count())->toBe(1)
        ->and($aircraft->maintenanceEvents()->first()->maintenance_rule_id)->toBe($rule->id)
        ->and($aircraft->maintenanceEvents()->first()->due_on->toDateString())->toBe('2026-07-18');
});

test('maintenance event generation skips demo rules without configured intervals', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [, $flight, $aircraft] = maintenanceEventReadyFlight();
    MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'name' => 'Regla demo sin frecuencia',
        'blocks_aircraft' => true,
        'is_active' => true,
    ]);

    $events = app(GenerateMaintenanceEventsForFlight::class)->handle($flight);

    expect($events)->toHaveCount(0)
        ->and($aircraft->maintenanceEvents()->count())->toBe(0);
});

function maintenanceEventReadyFlight(): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $aircraft = Aircraft::factory()->create([
        'current_hobbs_hours' => '100.00',
        'current_flight_hours' => '70.00',
    ]);
    $flight = Flight::factory()->create([
        'aircraft_id' => $aircraft->id,
        'status' => FlightStatus::Completed,
    ]);
    maintenanceEventFuelLocation();

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        actualDepartureAt: CarbonImmutable::parse('2026-07-11 14:00:00', 'UTC'),
        actualArrivalAt: CarbonImmutable::parse('2026-07-11 15:00:00', 'UTC'),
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

function maintenanceEventFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'MEV'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo eventos mantenimiento',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque eventos mantenimiento '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
