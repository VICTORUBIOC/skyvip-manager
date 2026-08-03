<?php

namespace App\Services\Finance;

use App\ValueObjects\DecimalQuantity;
use InvalidArgumentException;

class FuelCostCalculator
{
    public function unitCost(): DecimalQuantity
    {
        return DecimalQuantity::fromString(
            (string) config('skyvip.finance.direct_costs.fuel_unit_cost_usd', '0.00'),
            'Fuel unit cost',
        );
    }

    public function total(DecimalQuantity $gallons, DecimalQuantity $unitCost): DecimalQuantity
    {
        if ($unitCost->minorUnits < 0) {
            throw new InvalidArgumentException('Fuel unit cost must be non-negative.');
        }

        return DecimalQuantity::fromMinorUnits(intdiv(($gallons->minorUnits * $unitCost->minorUnits) + 50, 100));
    }
}
