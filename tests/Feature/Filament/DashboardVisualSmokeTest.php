<?php

use App\Enums\Access\RoleName;
use App\Filament\Pages\CrewDashboard;
use App\Filament\Pages\MaintenanceHub;
use App\Filament\Pages\ManagementDashboard;
use App\Filament\Pages\OperationsDashboard;
use App\Models\Pilot;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('role dashboards render responsive KPI cards', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleName::Administrator->value);

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $maintenance = User::factory()->create();
    $maintenance->assignRole(RoleName::Maintenance->value);

    $this->actingAs($administrator)
        ->get(OperationsDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('wrap-anywhere', false)
        ->assertSee('Vuelos programados hoy');

    $this->actingAs($management)
        ->get(ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('wrap-anywhere', false)
        ->assertSee('Margen directo');

    $this->actingAs($pilotUser)
        ->get(CrewDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('wrap-anywhere', false)
        ->assertSee('Proximo vuelo');

    $this->actingAs($maintenance)
        ->get(MaintenanceHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('wrap-anywhere', false)
        ->assertSee('Resumen de flota');
});
