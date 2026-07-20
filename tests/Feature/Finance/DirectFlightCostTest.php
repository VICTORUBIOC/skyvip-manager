<?php

use App\Actions\Finance\RecordDirectFlightCosts;
use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Config;

test('administrative closure records direct flight costs once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$operations, $management, $flight] = directCostReadyFlight();

    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional con costos.');
    $administrative = app(AdministrativelyCloseFlight::class)->handle($operations, $operational->refresh(), 'Cierre administrativo con costos.');

    $entries = $administrative->financialEntries()->orderBy('source')->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('category')->unique()->first())->toBe(FinancialCategory::DirectCost)
        ->and($entries->firstWhere('source', FinancialEntrySource::FuelConsumption)?->amount)->toBe('109.50')
        ->and($entries->firstWhere('source', FinancialEntrySource::MaintenanceReserve)?->amount)->toBe('36.00')
        ->and($entries->firstWhere('source', FinancialEntrySource::FuelConsumption)?->snapshot['provisional'])->toBeTrue();

    app(AdministrativelyCloseFlight::class)->handle($operations, $administrative->refresh(), 'Reintento administrativo con costos.');

    expect($flight->financialEntries()->count())->toBe(2);
});

test('direct flight cost action is idempotent and uses configurable demo rates', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('skyvip.finance.direct_costs.fuel_unit_cost_usd', '2.00');
    Config::set('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd', '60.00');

    [$operations, , $flight] = directCostReadyFlight();
    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional costos configurados.');

    $first = app(RecordDirectFlightCosts::class)->handle($operational->refresh());
    $second = app(RecordDirectFlightCosts::class)->handle($operational->refresh());

    expect($first)->toHaveCount(2)
        ->and($second)->toHaveCount(2)
        ->and($operational->financialEntries()->count())->toBe(2)
        ->and($operational->financialEntries()->where('source', FinancialEntrySource::FuelConsumption->value)->first()->amount)->toBe('36.50')
        ->and($operational->financialEntries()->where('source', FinancialEntrySource::MaintenanceReserve->value)->first()->amount)->toBe('54.00');
});

test('direct flight cost action skips zero provisional rates', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('skyvip.finance.direct_costs.fuel_unit_cost_usd', '0.00');
    Config::set('skyvip.finance.direct_costs.maintenance_reserve_per_flight_hour_usd', '0.00');

    [$operations, , $flight] = directCostReadyFlight();
    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional sin costos.');

    $entries = app(RecordDirectFlightCosts::class)->handle($operational->refresh());

    expect($entries)->toHaveCount(0)
        ->and($operational->financialEntries()->count())->toBe(0);
});

function directCostReadyFlight(): array
{
    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::PostFlight]);
    directCostFuelLocation();

    app(RecordFlightParameters::class)->handle($operations, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($operations, $flight->refresh());
    completeDemoChecklistForFlight($operations, $flight->refresh());

    return [$operations, $management, $flight->refresh()];
}

function directCostFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'DFC'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo costos directos',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque costos directos '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
