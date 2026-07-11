<?php

use App\Enums\Access\RoleName;
use App\Filament\Pages\FlightBoard;
use App\Filament\Pages\MaintenanceHub;
use App\Filament\Pages\OperationsDashboard;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('panel provider configures sky vip shell chrome', function () {
    $provider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));

    expect($provider)->toContain("->brandName('SKY VIP')");
    expect($provider)->toContain('->sidebarCollapsibleOnDesktop()');
    expect($provider)->toContain('->navigationGroups(');
});

test('administrator can access operational shell pages', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $this->actingAs($user)
        ->get(OperationsDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk();
});

test('role permissions guard direct access to shell pages', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilot = User::factory()->create();
    $pilot->assignRole(RoleName::Pilot->value);

    $this->actingAs($pilot)
        ->get(FlightBoard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk();

    $this->actingAs($pilot)
        ->get(MaintenanceHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});
