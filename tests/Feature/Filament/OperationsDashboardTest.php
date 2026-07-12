<?php

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\OperationsDashboard;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

afterEach(function (): void {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

test('operations dashboard renders operational kpis and critical worklists', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-07-11 10:00:00', 'America/Guayaquil'));
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-11 10:00:00', 'America/Guayaquil'));

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $scheduled = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-11 13:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-11 14:00:00', 'UTC'),
    ]);
    Flight::factory()->create([
        'status' => FlightStatus::InProgress,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-11 15:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-11 16:00:00', 'UTC'),
    ]);
    Flight::factory()->create([
        'status' => FlightStatus::Completed,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-11 17:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-11 18:00:00', 'UTC'),
    ]);

    Alert::factory()->create([
        'severity' => AlertSeverity::Critical,
        'status' => AlertStatus::Open,
        'title' => 'Bloqueo critico demo',
        'message' => 'Alerta critica para dashboard.',
        'flight_id' => $scheduled->id,
        'aircraft_id' => $scheduled->aircraft_id,
        'source' => 'test:dashboard-critical',
    ]);

    $this->actingAs($user)
        ->get(OperationsDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Vuelos programados hoy')
        ->assertSee('Vuelos activos')
        ->assertSee('Pendientes de cierre')
        ->assertSee('Aeronaves disponibles')
        ->assertSee('Agenda del dia')
        ->assertSee('Origen pendiente')
        ->assertSee('Alertas criticas')
        ->assertSee('Bloqueo critico demo');
});
