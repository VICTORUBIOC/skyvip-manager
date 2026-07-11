<?php

namespace App\Enums\Maintenance;

enum MaintenanceEventStatus: string
{
    case Open = 'open';
    case Completed = 'completed';
}
