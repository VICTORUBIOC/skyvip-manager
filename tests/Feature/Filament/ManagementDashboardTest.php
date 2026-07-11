<?php

use App\Enums\Access\RoleName;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\ManagementDashboard;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

test('management dashboard renders financial demo kpis for management', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Management->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::AdministrativelyClosed,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-11 13:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-11 14:00:00', 'UTC'),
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
        ->assertSee('Ingresos demo')
        ->assertSee('USD 500.00')
        ->assertSee('Costos directos')
        ->assertSee('USD 145.50')
        ->assertSee('Margen directo')
        ->assertSee('USD 354.50')
        ->assertSee('Utilizacion flota')
        ->assertSee('Cumplimiento demo')
        ->assertSee('Margenes recientes');
});

test('management dashboard rejects operations role direct access', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    $this->actingAs($user)
        ->get(ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});
