<?php

namespace App\Services\Finance;

use App\Models\Aircraft;
use App\ValueObjects\DecimalQuantity;
use App\ValueObjects\FuelUnitCost;

class FuelCostCalculator
{
    public function unitCost(?Aircraft $aircraft = null): FuelUnitCost
    {
        return FuelUnitCost::fromString(
            (string) ($aircraft?->fuel_unit_cost
                ?? config('skyvip.finance.direct_costs.fuel_unit_cost_usd', '0.00')),
            'Fuel unit cost',
        );
    }

    public function fromUnitCost(string $value, string $label = 'Fuel unit cost'): FuelUnitCost
    {
        return FuelUnitCost::fromString($value, $label);
    }

    public function total(DecimalQuantity $gallons, FuelUnitCost $unitCost): DecimalQuantity
    {
        return DecimalQuantity::fromMinorUnits(intdiv(($gallons->minorUnits * $unitCost->tenThousandths) + 5000, 10000));
    }
}
