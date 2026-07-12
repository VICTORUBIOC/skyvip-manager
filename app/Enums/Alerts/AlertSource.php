<?php

namespace App\Enums\Alerts;

enum AlertSource: string
{
    case FuelConsumption = 'fuel_consumption';
    case MaintenanceEvent = 'maintenance_event';
    case ChecklistTemplateMissing = 'checklist_template_missing';
}
