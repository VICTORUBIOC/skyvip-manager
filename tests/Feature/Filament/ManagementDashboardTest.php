<?php

use App\Enums\Access\RoleName;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\ManagementDashboard;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

afterEach(function (): void {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

test('management dashboard renders financial kpis for management', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-12 10:00:00', 'America/Guayaquil'));

    $user = User::factory()->create();
    $user->assignRole(RoleName::Management->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::AdministrativelyClosed,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-12 13:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-12 14:00:00', 'UTC'),
    ]);

    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::Revenue,
        'source' => FinancialEntrySource::RevenueSnapshot,
        'description' => 'Ingreso demo',
        'amount' => '500.00',
        'currency' => 'USD',
    ]);
    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::DirectCost,
        'source' => FinancialEntrySource::FuelConsumption,
        'description' => 'Costo combustible demo',
        'amount' => '100.00',
        'currency' => 'USD',
    ]);
    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::DirectCost,
        'source' => FinancialEntrySource::MaintenanceReserve,
        'description' => 'Reserva demo',
        'amount' => '45.50',
        'currency' => 'USD',
    ]);
    FlightFinancialEntry::query()->create([
        'flight_id' => $flight->id,
        'category' => FinancialCategory::DirectMargin,
        'source' => FinancialEntrySource::DirectMargin,
        'description' => 'Margen demo',
        'amount' => '354.50',
        'currency' => 'USD',
    ]);

    $this->actingAs($user)
        ->get(ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Ingresos generados hoy')
        ->assertSee('USD 500.00')
        ->assertSee('Costos directos hoy')
        ->assertSee('USD 145.50')
        ->assertSee('Combustible USD 100.00 / 68.72%')
        ->assertSee('Margen directo hoy')
        ->assertSee('USD 354.50')
        ->assertSee('Vuelos activos')
        ->assertSee('Ingresos, costos y margen')
        ->assertDontSee('Cumplimiento demo');
});

test('management dashboard rejects operations role direct access', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    $this->actingAs($user)
        ->get(ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});
