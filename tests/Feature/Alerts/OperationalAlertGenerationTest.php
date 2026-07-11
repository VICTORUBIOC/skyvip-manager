<?php

use App\Actions\Alerts\GenerateOperationalAlertsForFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceCounterBasis;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\MaintenanceRule;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Config;

test('operational closure generates fuel and maintenance alerts once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = alertReadyFlight();

    MaintenanceRule::query()->create([
        'aircraft_id' => $flight->aircraft_id,
        'name' => 'Bloqueo alerta demo',
        'counter_basis' => MaintenanceCounterBasis::Flight,
        'interval_hours' => '5.00',
        'blocks_aircraft' => true,
        'is_active' => true,
    ]);

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre con alertas.');

    $alerts = $closed->alerts()->orderBy('severity')->get();

    expect($alerts)->toHaveCount(2)
        ->and($alerts->pluck('status')->unique()->first())->toBe(AlertStatus::Open)
        ->and($alerts->firstWhere('severity', AlertSeverity::Critical)?->source)->toStartWith(AlertSource::MaintenanceEvent->value.':')
        ->and($alerts->firstWhere('severity', AlertSeverity::Warning)?->source)->toBe(AlertSource::FuelConsumption->value.':'.$flight->id);

    app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento con alertas.');

    expect($flight->alerts()->count())->toBe(2);
});

test('operational alerts skip fuel consumption below configured threshold', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('skyvip.alerts.fuel_consumption_warning_quantity', '99.00');

    [$actor, $flight] = alertReadyFlight();
    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre sin alerta combustible.');

    $alerts = app(GenerateOperationalAlertsForFlight::class)->handle($closed->refresh());

    expect($alerts)->toHaveCount(0)
        ->and($closed->alerts()->count())->toBe(0);
});

function alertReadyFlight(): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::Completed]);
    alertFuelLocation();

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($actor, $flight->refresh());

    return [$actor, $flight->refresh()];
}

function alertFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'ALT'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo alertas',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque alertas '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
