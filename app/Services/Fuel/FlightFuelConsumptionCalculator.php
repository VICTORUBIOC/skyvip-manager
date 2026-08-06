<?php

namespace App\Services\Fuel;

use App\Models\Flight;
use App\ValueObjects\DecimalQuantity;
use InvalidArgumentException;

class FlightFuelConsumptionCalculator
{
    public function calculate(Flight $flight, ?string $departure = null, ?string $arrival = null): DecimalQuantity
    {
        $departure ??= $flight->parameters?->fuel_before;
        $arrival ??= $flight->parameters?->fuel_after;

        if ($departure === null || $arrival === null) {
            throw new InvalidArgumentException('Registre el combustible de salida y llegada antes de calcular el consumo.');
        }

        $available = DecimalQuantity::fromString($departure, 'Combustible de salida');
        $refills = $flight->relationLoaded('inFlightRefills')
            ? $flight->inFlightRefills
            : $flight->inFlightRefills()->get();

        foreach ($refills as $refill) {
            $available = $available->plus(DecimalQuantity::fromString((string) $refill->quantity, 'Galones del refill'));
        }

        $arrivalQuantity = DecimalQuantity::fromString($arrival, 'Combustible de llegada');

        if ($arrivalQuantity->isGreaterThan($available)) {
            throw new InvalidArgumentException('El combustible de llegada no puede superar el combustible de salida más los refills registrados durante el vuelo.');
        }

        return $available->difference($arrivalQuantity, 'El combustible consumido');
    }
}
