<?php

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('roles and permissions are seeded', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    foreach (RoleName::values() as $role) {
        $this->assertDatabaseHas('roles', ['name' => $role, 'guard_name' => 'web']);
    }

    foreach (PermissionName::values() as $permission) {
        $this->assertDatabaseHas('permissions', ['name' => $permission, 'guard_name' => 'web']);
    }
});

test('operational navigation permissions are assigned by role', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilot = User::factory()->create();
    $pilot->assignRole(RoleName::Pilot->value);

    $maintenance = User::factory()->create();
    $maintenance->assignRole(RoleName::Maintenance->value);

    expect($pilot->can(PermissionName::ViewFlights->value))->toBeTrue();
    expect($pilot->can(PermissionName::ViewCrewDashboard->value))->toBeTrue();
    expect($pilot->can(PermissionName::RecordFlightParameters->value))->toBeTrue();
    expect($pilot->can(PermissionName::OperationallyCloseFlights->value))->toBeFalse();
    expect($pilot->can(PermissionName::AdministrativelyCloseFlights->value))->toBeFalse();
    expect($pilot->can(PermissionName::ExecuteChecklists->value))->toBeTrue();
    expect($pilot->can(PermissionName::RecordFuelMovements->value))->toBeFalse();
    expect($pilot->can(PermissionName::CreateQuotes->value))->toBeFalse();
    expect($pilot->can(PermissionName::ViewMaintenance->value))->toBeFalse();
    expect($maintenance->can(PermissionName::ViewMaintenance->value))->toBeTrue();
    expect($maintenance->can(PermissionName::ViewQuotes->value))->toBeFalse();
    expect($maintenance->can(PermissionName::RecordFlightParameters->value))->toBeFalse();
    expect($maintenance->can(PermissionName::OperationallyCloseFlights->value))->toBeFalse();
    expect($maintenance->can(PermissionName::AdministrativelyCloseFlights->value))->toBeFalse();
    expect($maintenance->can(PermissionName::ExecuteChecklists->value))->toBeFalse();
    expect($maintenance->can(PermissionName::RecordFuelMovements->value))->toBeFalse();

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    expect($management->can(PermissionName::OperationallyCloseFlights->value))->toBeTrue();
    expect($management->can(PermissionName::AdministrativelyCloseFlights->value))->toBeTrue();
    expect($management->can(PermissionName::RecordFuelMovements->value))->toBeTrue();
    expect($management->can(PermissionName::ViewManagementDashboard->value))->toBeTrue();
    expect($management->can(PermissionName::ViewCrewDashboard->value))->toBeFalse();

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    expect($operations->can(PermissionName::ViewManagementDashboard->value))->toBeFalse();
    expect($operations->can(PermissionName::ViewQuotes->value))->toBeTrue();
    expect($operations->can(PermissionName::CreateFlights->value))->toBeTrue();
    expect($operations->can(PermissionName::UpdateFlights->value))->toBeTrue();
    expect($operations->can(PermissionName::ChangeFlightStatus->value))->toBeTrue();
    expect($operations->can(PermissionName::RecordFlightParameters->value))->toBeTrue();
    expect($operations->can(PermissionName::OperationallyCloseFlights->value))->toBeTrue();
    expect($operations->can(PermissionName::AdministrativelyCloseFlights->value))->toBeFalse();
    expect($operations->can(PermissionName::ExecuteChecklists->value))->toBeTrue();
    expect($operations->can(PermissionName::RecordFuelMovements->value))->toBeTrue();
    expect($operations->can(PermissionName::CreateQuotes->value))->toBeTrue();
    expect($operations->can(PermissionName::UpdateQuotes->value))->toBeTrue();
    expect($operations->can(PermissionName::ChangeQuoteStatus->value))->toBeTrue();
    expect($operations->can(PermissionName::ApproveQuotes->value))->toBeFalse();
    expect($operations->can(PermissionName::ConvertQuotes->value))->toBeTrue();
});

test('demo user victor rubio is seeded as administrator', function () {
    $this->seed();

    $user = User::query()
        ->where('email', 'victor.rubio@skyvip.test')
        ->firstOrFail();

    expect($user->name)->toBe('Victor Rubio');
    expect($user->hasRole(RoleName::Administrator->value))->toBeTrue();
});

test('admin panel requires explicit panel access permission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

test('administrator can access filament dashboard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();
});

test('user policy delegates to granular permissions', function () {
    $permission = Permission::findOrCreate(PermissionName::ViewUsers->value);
    $role = Role::findOrCreate(RoleName::Management->value);
    $role->syncPermissions([$permission]);

    $manager = User::factory()->create();
    $manager->assignRole($role);

    $regularUser = User::factory()->create();

    expect($manager->can('viewAny', User::class))->toBeTrue();
    expect($regularUser->can('viewAny', User::class))->toBeFalse();
});
