<?php

use App\Actions\Finance\RecordDirectFlightCosts;
use App\Actions\Maintenance\UpdateAircraftOperationalSettings;
use App\Enums\Access\RoleName;
use App\Enums\Finance\FinancialEntrySource;
use App\Filament\Pages\AircraftOperationalSettings;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\FlightParameter;
use App\Models\User;
use App\Services\Finance\FlightOperationalReportQuery;
use Database\Seeders\RolesAndPermissionsSeeder;

test('aircraft operational settings are restricted to authorized roles', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $this->actingAs($management)
        ->get(AircraftOperationalSettings::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk();

    $this->actingAs($operations)
        ->get(AircraftOperationalSettings::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});

test('management can manage aircraft costs and independent counters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Management->value);
    $aircraft = Aircraft::factory()->create();

    app(UpdateAircraftOperationalSettings::class)->handle($actor, $aircraft, [
        'fuel_unit_cost' => '3.2500',
        'aircraft_hourly_cost' => '88.0000',
        'current_hobbs_hours' => '1245.60',
        'current_flight_hours' => '1180.25',
    ]);

    expect($aircraft->refresh())
        ->fuel_unit_cost->toBe('3.2500')
        ->aircraft_hourly_cost->toBe('88.0000')
        ->current_hobbs_hours->toBe('1245.60')
        ->current_flight_hours->toBe('1180.25');
});

test('aircraft operational costs feed direct flight costs and the operational report', function () {
    $aircraft = Aircraft::factory()->create([
        'fuel_unit_cost' => '3.2500',
        'aircraft_hourly_cost' => '88.0000',
    ]);
    $flight = Flight::factory()->create([
        'aircraft_id' => $aircraft->id,
        'operationally_closed_at' => now(),
    ]);

    FlightParameter::query()->create([
        'flight_id' => $flight->id,
        'hobbs_start' => '120.00',
        'hobbs_end' => '121.50',
        'flight_start' => '80.00',
        'flight_end' => '81.50',
        'hobbs_minutes' => 90,
        'flight_minutes' => 90,
        'fuel_before' => '60.00',
        'fuel_after' => '50.00',
        'fuel_consumed' => '10.00',
    ]);

    app(RecordDirectFlightCosts::class)->handle($flight->refresh());

    $entries = $flight->financialEntries()->get();
    $report = app(FlightOperationalReportQuery::class)->get()->firstWhere('aircraft', $aircraft->registration);

    expect($entries->firstWhere('source', FinancialEntrySource::FuelConsumption)?->amount)->toBe('32.50')
        ->and($entries->firstWhere('source', FinancialEntrySource::MaintenanceReserve)?->amount)->toBe('132.00')
        ->and($report)->not->toBeNull()
        ->and($report['fuel_unit_cost'])->toBe('3.25')
        ->and($report['aircraft_hourly_cost'])->toBe('88.00')
        ->and($report['fuel_cost'])->toBe('32.50')
        ->and($report['aircraft_cost'])->toBe('132.00')
        ->and($report['total_cost'])->toBe('164.50');
});
