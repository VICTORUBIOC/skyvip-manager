<?php

namespace App\Enums\Access;

enum PermissionName: string
{
    case AccessAdminPanel = 'admin.panel.access';
    case ViewOperations = 'operations.view';
    case ViewManagementDashboard = 'management.dashboard.view';
    case ViewCrewDashboard = 'crew.dashboard.view';
    case ViewFlights = 'flights.view';
    case CreateFlights = 'flights.create';
    case UpdateFlights = 'flights.update';
    case ChangeFlightStatus = 'flights.change-status';
    case RecordFlightParameters = 'flights.record-parameters';
    case OperationallyCloseFlights = 'flights.operational-close';
    case AdministrativelyCloseFlights = 'flights.administrative-close';
    case ExecuteChecklists = 'checklists.execute';
    case RecordFuelMovements = 'fuel.record-movements';
    case ViewFuelReports = 'fuel.view-reports';
    case ViewCustomers = 'customers.view';
    case CreateCustomers = 'customers.create';
    case UpdateCustomers = 'customers.update';
    case ManageBillingProfiles = 'billing-profiles.manage';
    case ViewQuotes = 'quotes.view';
    case CreateQuotes = 'quotes.create';
    case UpdateQuotes = 'quotes.update';
    case ChangeQuoteStatus = 'quotes.change-status';
    case ConvertQuotes = 'quotes.convert';
    case ViewStudents = 'students.view';
    case ManageChecklistTemplates = 'checklist-templates.manage';
    case ViewMaintenance = 'maintenance.view';
    case ManageAircraftOperationalSettings = 'aircraft-operational-settings.manage';
    case ViewAlerts = 'alerts.view';
    case ViewUsers = 'users.view';
    case CreateUsers = 'users.create';
    case UpdateUsers = 'users.update';
    case DeleteUsers = 'users.delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }
}
