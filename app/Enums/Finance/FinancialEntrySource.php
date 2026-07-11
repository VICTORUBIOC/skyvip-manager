<?php

namespace App\Enums\Finance;

enum FinancialEntrySource: string
{
    case FuelConsumption = 'fuel_consumption';
    case MaintenanceReserve = 'maintenance_reserve';
    case RevenueSnapshot = 'revenue_snapshot';
    case DirectMargin = 'direct_margin';
}
