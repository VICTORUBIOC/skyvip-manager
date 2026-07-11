<?php

namespace App\Actions\Flights;

use App\Models\Flight;
use App\Models\FlightParameter;
use App\Models\User;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class CalculateFlightParameters
{
    public function handle(User $actor, Flight $flight): Flight
    {
        Gate::forUser($actor)->authorize('recordParameters', $flight);

        $parameters = $flight->parameters()->first();

        if (! $parameters instanceof FlightParameter) {
            throw new InvalidArgumentException('Flight parameters must be recorded before calculation.');
        }

        $hobbsDuration = $this->counterDuration($parameters->hobbs_start, $parameters->hobbs_end, 'Hobbs');
        $flightDuration = $this->counterDuration($parameters->flight_start, $parameters->flight_end, 'Flight');
        $fuelConsumed = $this->fuelConsumed($parameters);

        return DB::transaction(function () use ($flight, $parameters, $hobbsDuration, $flightDuration, $fuelConsumed): Flight {
            $parameters->forceFill([
                'hobbs_minutes' => $this->hoursToMinutes($hobbsDuration),
                'flight_minutes' => $this->hoursToMinutes($flightDuration),
                'fuel_consumed' => $fuelConsumed->value,
            ])->save();

            return $flight->refresh()->load(['parameters']);
        });
    }

    private function counterDuration(?string $start, ?string $end, string $label): DecimalQuantity
    {
        $startDecimal = $this->requiredDecimal($start, "{$label} start");
        $endDecimal = $this->requiredDecimal($end, "{$label} end");

        if ($endDecimal->isLowerThan($startDecimal)) {
            throw new InvalidArgumentException("{$label} end cannot be lower than {$label} start.");
        }

        return $endDecimal->difference($startDecimal, "{$label} duration");
    }

    private function fuelConsumed(FlightParameter $parameters): DecimalQuantity
    {
        $before = $this->requiredDecimal($parameters->fuel_before, 'Fuel before');
        $after = $this->requiredDecimal($parameters->fuel_after, 'Fuel after');

        if ($after->isGreaterThan($before)) {
            throw new InvalidArgumentException('Fuel after cannot be greater than fuel before.');
        }

        return $before->difference($after, 'Fuel consumed');
    }

    private function requiredDecimal(?string $value, string $label): DecimalQuantity
    {
        if ($value === null) {
            throw new InvalidArgumentException("{$label} is required before calculation.");
        }

        return DecimalQuantity::fromString($value, $label);
    }

    private function hoursToMinutes(DecimalQuantity $duration): int
    {
        $numerator = $duration->minorUnits * 60;

        return match (config('skyvip.flight_parameters.counter_minute_rounding', 'round')) {
            'floor' => intdiv($numerator, 100),
            'ceil' => intdiv($numerator + 99, 100),
            'round' => intdiv($numerator + 50, 100),
            default => throw new InvalidArgumentException('Invalid flight parameter rounding mode.'),
        };
    }
}
