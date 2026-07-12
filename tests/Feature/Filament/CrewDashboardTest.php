<?php

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\CrewDashboard;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightParameter;
use App\Models\Pilot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

test('pilot dashboard renders assigned flights checklists hours and alerts', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $user->id]);

    $upcoming = Flight::factory()->create([
        'pilot_id' => $pilot->id,
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-12 16:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-12 17:00:00', 'UTC'),
    ]);
    $completed = Flight::factory()->create([
        'pilot_id' => $pilot->id,
        'status' => FlightStatus::Completed,
    ]);
    FlightParameter::query()->create([
        'flight_id' => $completed->id,
        'flight_minutes' => 54,
    ]);
    FlightChecklist::query()->create([
        'flight_id' => $upcoming->id,
        'status' => ChecklistStatus::Pending,
        'name_snapshot' => 'Checklist demo tripulacion',
        'phase_snapshot' => 'preflight',
        'version_snapshot' => 1,
    ]);
    Alert::factory()->create([
        'severity' => AlertSeverity::Warning,
        'status' => AlertStatus::Open,
        'title' => 'Alerta asignada demo',
        'assigned_to_user_id' => $user->id,
        'source' => 'test:crew-alert',
    ]);

    $this->actingAs($user)
        ->get(CrewDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Proximos vuelos')
        ->assertSee('Checklists pendientes')
        ->assertSee('Horas demo')
        ->assertSee('0.90')
        ->assertSee('Alertas asignadas')
        ->assertSee('Alerta asignada demo');
});

test('instructor dashboard uses instructor assignments and rejects management role', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Instructor->value);
    $instructor = Pilot::factory()->create(['user_id' => $user->id]);

    Flight::factory()->create([
        'instructor_id' => $instructor->id,
        'status' => FlightStatus::Confirmed,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-07-12 18:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-07-12 19:00:00', 'UTC'),
    ]);

    $this->actingAs($user)
        ->get(CrewDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Proximos vuelos');

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $this->actingAs($management)
        ->get(CrewDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});
