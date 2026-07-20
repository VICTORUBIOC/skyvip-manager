<?php

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Filament\Pages\ManagementDashboard;
use App\Models\Aircraft;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use App\Models\User;
use App\Services\Dashboard\ManagementDashboardQuery;
use App\Services\Dashboard\OperationsDashboardQuery;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

afterEach(function (): void {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

test('management query calculates revenue direct costs margin and active flights for today', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));

    $flight = Flight::factory()->create([
        'status' => FlightStatus::PostFlight,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-12 15:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-12 16:00:00', 'UTC'),
    ]);

    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::Revenue,
        'source' => FinancialEntrySource::RevenueSnapshot,
        'description' => 'Ingreso ficticio',
        'amount' => '900.00',
        'currency' => 'USD',
    ]);
    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::DirectCost,
        'source' => FinancialEntrySource::FuelConsumption,
        'description' => 'Combustible ficticio',
        'amount' => '150.00',
        'currency' => 'USD',
    ]);
    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::DirectCost,
        'source' => FinancialEntrySource::MaintenanceReserve,
        'description' => 'Reserva ficticia',
        'amount' => '50.00',
        'currency' => 'USD',
    ]);

    $data = app(ManagementDashboardQuery::class)->get();

    expect($data['kpis'][0]['value'])->toBe('USD 900.00');
    expect($data['kpis'][1]['value'])->toBe('USD 200.00');
    expect($data['kpis'][1]['meta'])->toContain('Combustible USD 150.00 / 75.00%');
    expect($data['kpis'][2]['value'])->toBe('USD 700.00');
    expect($data['kpis'][3]['value'])->toBe('1');
});

test('operations query reports active flights and fleet availability without management metrics', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));

    $availableAircraft = Aircraft::factory()->create(['is_active' => true]);
    $blockedAircraft = Aircraft::factory()->create(['is_active' => true]);

    Flight::factory()->create([
        'aircraft_id' => $availableAircraft->id,
        'status' => FlightStatus::Authorized,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-12 13:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-12 14:00:00', 'UTC'),
    ]);

    $rule = MaintenanceRule::query()->create([
        'aircraft_id' => $blockedAircraft->id,
        'name' => 'Bloqueo ficticio',
        'blocks_aircraft' => true,
        'is_active' => true,
    ]);
    MaintenanceEvent::query()->create([
        'maintenance_rule_id' => $rule->id,
        'aircraft_id' => $blockedAircraft->id,
        'status' => MaintenanceEventStatus::Open,
        'title' => 'Bloqueo demo',
    ]);
    Alert::factory()->create([
        'severity' => AlertSeverity::Critical,
        'status' => AlertStatus::Open,
        'aircraft_id' => $blockedAircraft->id,
        'title' => 'Alerta critica visible',
    ]);

    $data = app(OperationsDashboardQuery::class)->get();

    expect($data['kpis'][1]['value'])->toBe('1');
    expect($data['fleet']['total'])->toBe(2);
    expect($data['fleet']['available'])->toBe(1);
    expect(collect($data['kpis'])->pluck('label'))->not->toContain('Ingresos generados hoy');
    expect($data['alerts'][0]['title'])->toBe('Alerta critica visible');
});

test('operations role cannot access management dashboard metrics by url', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    $this->actingAs($user)
        ->get(ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});
