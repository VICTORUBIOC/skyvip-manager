<?php

namespace Database\Seeders;

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value);
        }

        $this->syncRole(RoleName::Administrator, PermissionName::values());
        $this->syncRole(RoleName::Management, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewOperations->value,
            PermissionName::ViewManagementDashboard->value,
            PermissionName::ViewFlights->value,
            PermissionName::CreateFlights->value,
            PermissionName::UpdateFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::OperationallyCloseFlights->value,
            PermissionName::AdministrativelyCloseFlights->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::RecordFuelMovements->value,
            PermissionName::ViewQuotes->value,
            PermissionName::CreateQuotes->value,
            PermissionName::UpdateQuotes->value,
            PermissionName::ChangeQuoteStatus->value,
            PermissionName::ApproveQuotes->value,
            PermissionName::ConvertQuotes->value,
            PermissionName::ViewAlerts->value,
            PermissionName::ViewUsers->value,
        ]);
        $this->syncRole(RoleName::Operations, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewOperations->value,
            PermissionName::ViewFlights->value,
            PermissionName::CreateFlights->value,
            PermissionName::UpdateFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::OperationallyCloseFlights->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::RecordFuelMovements->value,
            PermissionName::ViewQuotes->value,
            PermissionName::CreateQuotes->value,
            PermissionName::UpdateQuotes->value,
            PermissionName::ChangeQuoteStatus->value,
            PermissionName::ConvertQuotes->value,
            PermissionName::ViewAlerts->value,
            PermissionName::ViewUsers->value,
        ]);
        $this->syncRole(RoleName::Pilot, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewCrewDashboard->value,
            PermissionName::ViewFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::ViewAlerts->value,
        ]);
        $this->syncRole(RoleName::Instructor, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewCrewDashboard->value,
            PermissionName::ViewFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::ViewStudents->value,
            PermissionName::ViewAlerts->value,
        ]);
        $this->syncRole(RoleName::Maintenance, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewMaintenance->value,
            PermissionName::ViewAlerts->value,
        ]);

        $demoUser = User::query()->updateOrCreate(
            ['email' => 'victor.rubio@skyvip.test'],
            [
                'name' => 'Victor Rubio',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $demoUser->syncRoles([RoleName::Administrator->value]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $permissions
     */
    private function syncRole(RoleName $roleName, array $permissions): void
    {
        Role::findOrCreate($roleName->value)
            ->syncPermissions($permissions);
    }
}
