<?php

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Filament\Pages\MaintenanceHub;
use App\Models\Aircraft;
use App\Models\Alert;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('maintenance dashboard renders events blocks alerts and counters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Maintenance->value);

    $aircraft = Aircraft::factory()->create([
        'current_hobbs_hours' => '10.50',
        'current_flight_hours' => '4.25',
    ]);
    $rule = MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'name' => 'Bloqueo dashboard demo',
        'blocks_aircraft' => true,
        'is_active' => true,
    ]);
    MaintenanceEvent::query()->create([
        'maintenance_rule_id' => $rule->id,
        'aircraft_id' => $aircraft->id,
        'status' => MaintenanceEventStatus::Open,
        'title' => 'Evento abierto dashboard',
        'due_on' => '2026-07-20',
    ]);

    foreach ([AlertSeverity::Critical, AlertSeverity::Warning, AlertSeverity::Info] as $severity) {
        Alert::factory()->create([
            'severity' => $severity,
            'status' => AlertStatus::Open,
            'source' => 'test:maintenance-'.$severity->value,
        ]);
    }

    $this->actingAs($user)
        ->get(MaintenanceHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Aeronaves disponibles')
        ->assertSee('Mantenimientos proximos')
        ->assertSee('Mantenimientos vencidos')
        ->assertSee('Novedades criticas abiertas')
        ->assertSee('Resumen de flota')
        ->assertSee('Hobbs 10.50 / Flight 4.25')
        ->assertSee('Evento abierto dashboard');
});
