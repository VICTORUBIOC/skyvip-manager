<?php

namespace App\Services\Fuel;

use App\Models\FuelAdvance;
use App\ValueObjects\DecimalQuantity;

class FuelAdvanceBalanceService
{
    /** @return array{usd: string, gallons: string, usd_cents: int, gallon_hundredths: int} */
    public function balance(FuelAdvance $advance): array
    {
        $advance->loadMissing('applications');
        $usedUsd = $advance->applications->sum(fn ($application): int => DecimalQuantity::fromString((string) $application->amount_applied, 'Aplicación de anticipo')->minorUnits);
        $usedGallons = $advance->applications->sum(fn ($application): int => DecimalQuantity::fromString((string) $application->gallons_applied, 'Galones aplicados')->minorUnits);
        $usd = DecimalQuantity::fromString((string) $advance->amount_paid, 'Anticipo')->minorUnits - $usedUsd;
        $gallons = DecimalQuantity::fromString((string) $advance->credited_gallons, 'Galones acreditados')->minorUnits - $usedGallons;
        return ['usd' => DecimalQuantity::fromMinorUnits($usd)->value, 'gallons' => DecimalQuantity::fromMinorUnits($gallons)->value, 'usd_cents' => $usd, 'gallon_hundredths' => $gallons];
    }
}
