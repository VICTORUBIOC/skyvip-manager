<?php

namespace App\Enums\Alerts;

enum AlertSource: string
{
    case FuelConsumption = 'fuel_consumption';
    case MaintenanceEvent = 'maintenance_event';
    case ChecklistTemplateMissing = 'checklist_template_missing';
    case CriticalChecklistPending = 'critical_checklist_pending';
    case PilotMissing = 'pilot_missing';
    case InstructorMissing = 'instructor_missing';
    case AircraftBlocked = 'aircraft_blocked';
    case AdministrativeClosurePending = 'administrative_closure_pending';
}
