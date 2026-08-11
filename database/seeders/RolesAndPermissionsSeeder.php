<?php

namespace Database\Seeders;

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const LEGACY_INSTRUCTOR_ROLE = 'Instructor';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value);
        }

        $pilotPermissions = [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewCrewDashboard->value,
            PermissionName::ViewFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::OperationallyCloseFlights->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::ViewStudents->value,
            PermissionName::ViewAlerts->value,
        ];

        $operationsPermissions = [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewOperations->value,
            PermissionName::ViewFlights->value,
            PermissionName::CreateFlights->value,
            PermissionName::UpdateFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::OperationallyCloseFlights->value,
            PermissionName::AdministrativelyCloseFlights->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::RecordFuelMovements->value,
            PermissionName::ViewFuelReports->value,
            PermissionName::ViewCustomers->value,
            PermissionName::CreateCustomers->value,
            PermissionName::UpdateCustomers->value,
            PermissionName::ManageBillingProfiles->value,
            PermissionName::ViewQuotes->value,
            PermissionName::CreateQuotes->value,
            PermissionName::UpdateQuotes->value,
            PermissionName::ChangeQuoteStatus->value,
            PermissionName::ConvertQuotes->value,
            PermissionName::GenerateQuoteDocuments->value,
            PermissionName::RecordCollections->value,
            PermissionName::ViewCollections->value,
            PermissionName::VoidCollections->value,
            PermissionName::ManageFuelAdvances->value,
            PermissionName::ViewInternalCosts->value,
            PermissionName::ViewAirports->value,
            PermissionName::CreateAirports->value,
            PermissionName::UpdateAirports->value,
            PermissionName::ViewRoutes->value,
            PermissionName::CreateRoutes->value,
            PermissionName::UpdateRoutes->value,
            PermissionName::CreateReverseRoutes->value,
            PermissionName::ManageChecklistTemplates->value,
            PermissionName::ViewAlerts->value,
            PermissionName::ViewUsers->value,
        ];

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
            PermissionName::ViewFuelReports->value,
            PermissionName::ViewCustomers->value,
            PermissionName::CreateCustomers->value,
            PermissionName::UpdateCustomers->value,
            PermissionName::ManageBillingProfiles->value,
            PermissionName::ViewQuotes->value,
            PermissionName::CreateQuotes->value,
            PermissionName::UpdateQuotes->value,
            PermissionName::ChangeQuoteStatus->value,
            PermissionName::ConvertQuotes->value,
            PermissionName::GenerateQuoteDocuments->value,
            PermissionName::RecordCollections->value,
            PermissionName::ViewCollections->value,
            PermissionName::VoidCollections->value,
            PermissionName::ManageFuelAdvances->value,
            PermissionName::ViewInternalCosts->value,
            PermissionName::ViewAirports->value,
            PermissionName::ViewRoutes->value,
            PermissionName::ManageChecklistTemplates->value,
            PermissionName::ManageAircraftOperationalSettings->value,
            PermissionName::ViewAlerts->value,
            PermissionName::ViewUsers->value,
        ]);
        $this->syncRole(RoleName::Operations, array_values(array_unique([
            ...$operationsPermissions,
            ...$pilotPermissions,
        ])));
        $this->syncRole(RoleName::Commercial, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewOperations->value,
            PermissionName::ViewCrewDashboard->value,
            PermissionName::ViewFlights->value,
            PermissionName::CreateFlights->value,
            PermissionName::UpdateFlights->value,
            PermissionName::ChangeFlightStatus->value,
            PermissionName::RecordFlightParameters->value,
            PermissionName::OperationallyCloseFlights->value,
            PermissionName::AdministrativelyCloseFlights->value,
            PermissionName::ExecuteChecklists->value,
            PermissionName::RecordFuelMovements->value,
            PermissionName::ViewFuelReports->value,
            PermissionName::ViewCustomers->value,
            PermissionName::CreateCustomers->value,
            PermissionName::UpdateCustomers->value,
            PermissionName::ManageBillingProfiles->value,
            PermissionName::ViewQuotes->value,
            PermissionName::CreateQuotes->value,
            PermissionName::UpdateQuotes->value,
            PermissionName::ChangeQuoteStatus->value,
            PermissionName::ConvertQuotes->value,
            PermissionName::GenerateQuoteDocuments->value,
            PermissionName::ViewAlerts->value,
            PermissionName::ViewUsers->value,
        ]);
        $this->syncRole(RoleName::Pilot, $pilotPermissions);
        $this->syncRole(RoleName::Maintenance, [
            PermissionName::AccessAdminPanel->value,
            PermissionName::ViewFlights->value,
            PermissionName::ViewFuelReports->value,
            PermissionName::ViewMaintenance->value,
            PermissionName::ManageAircraftOperationalSettings->value,
            PermissionName::ManageChecklistTemplates->value,
            PermissionName::ViewAlerts->value,
        ]);

        $this->migrateLegacyInstructorRole();
        $this->migrateLegacyInstructorResponsibilities();

        $this->syncDemoUser('Victor Rubio', 'victor.rubio@skyvip.test', RoleName::Administrator);
        $this->syncDemoUser('Gerencia Demo', 'gerencia.demo@skyvip.test', RoleName::Management);
        $this->syncDemoUser('Operaciones Demo', 'operaciones.demo@skyvip.test', RoleName::Operations);
        $this->syncDemoUser('Piloto Demo', 'piloto.demo@skyvip.test', RoleName::Pilot);
        $this->syncDemoUser('Instructor Demo', 'instructor.demo@skyvip.test', RoleName::Pilot);
        $this->syncDemoUser('Mantenimiento Demo', 'mantenimiento.demo@skyvip.test', RoleName::Maintenance);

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

    private function syncDemoUser(string $name, string $email, RoleName $roleName): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $user->assignRole($roleName->value);
    }

    private function migrateLegacyInstructorRole(): void
    {
        $legacyRole = Role::query()
            ->where('name', self::LEGACY_INSTRUCTOR_ROLE)
            ->first();

        if (! $legacyRole instanceof Role) {
            return;
        }

        foreach ($legacyRole->users()->get() as $user) {
            $user->assignRole(RoleName::Pilot->value);
            $user->removeRole($legacyRole);
        }

        $legacyRole->delete();
    }

    private function migrateLegacyInstructorResponsibilities(): void
    {
        foreach ([
            ['checklist_templates', 'responsible_role'],
            ['checklist_template_items', 'responsible_role'],
            ['flight_checklists', 'responsible_role_snapshot'],
            ['flight_checklist_items', 'responsible_role_snapshot'],
        ] as [$table, $column]) {
            DB::table($table)
                ->where($column, self::LEGACY_INSTRUCTOR_ROLE)
                ->update([$column => RoleName::Pilot->value]);
        }
    }
}
