<?php

namespace App\Actions\Flights;

use App\Models\Flight;
use App\Models\User;
use App\Services\Fuel\FlightFuelConsumptionCalculator;
use App\ValueObjects\DecimalQuantity;
use App\ValueObjects\Flights\FlightParameterData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RecordFlightParameters
{
    public function __construct(private readonly FlightFuelConsumptionCalculator $fuelConsumption) {}

    public function handle(User $actor, Flight $flight, FlightParameterData $data): Flight
    {
        Gate::forUser($actor)->authorize('recordParameters', $flight);

        $this->assertChronology($data);
        $this->assertCounterPair('Hobbs', $data->hobbsStart, $data->hobbsEnd);
        $this->assertCounterPair('Flight', $data->flightStart, $data->flightEnd);
        $this->assertDecimal('Fuel before', $data->fuelBefore);
        $this->assertDecimal('Fuel after', $data->fuelAfter);

        if ($data->fuelBefore !== null && $data->fuelAfter !== null) {
            $this->fuelConsumption->calculate($flight, $data->fuelBefore, $data->fuelAfter);
        }

        return DB::transaction(function () use ($flight, $data): Flight {
            $flight->forceFill([
                'actual_departure_at' => $data->actualDepartureAt,
                'actual_arrival_at' => $data->actualArrivalAt,
            ])->save();

            $flight->parameters()->updateOrCreate(
                ['flight_id' => $flight->id],
                [
                    'hobbs_start' => $data->hobbsStart,
                    'hobbs_end' => $data->hobbsEnd,
                    'flight_start' => $data->flightStart,
                    'flight_end' => $data->flightEnd,
                    'fuel_before' => $data->fuelBefore,
                    'fuel_after' => $data->fuelAfter,
                    'notes' => $data->notes,
                    'no_incidents_declared' => $data->noIncidentsDeclared,
                ],
            );

            return $flight->refresh()->load(['parameters']);
        });
    }

    private function assertChronology(FlightParameterData $data): void
    {
        if ($data->actualDepartureAt !== null
            && $data->actualArrivalAt !== null
            && $data->actualArrivalAt->lessThan($data->actualDepartureAt)) {
            throw new InvalidArgumentException('Actual arrival cannot be before actual departure.');
        }
    }

    private function assertCounterPair(string $label, ?string $start, ?string $end): void
    {
        $startDecimal = DecimalQuantity::fromNullable($start, "{$label} start");
        $endDecimal = DecimalQuantity::fromNullable($end, "{$label} end");

        if ($startDecimal !== null && $endDecimal !== null && $endDecimal->isLowerThan($startDecimal)) {
            throw new InvalidArgumentException("{$label} end cannot be lower than {$label} start.");
        }
    }

    private function assertDecimal(string $label, ?string $value): void
    {
        DecimalQuantity::fromNullable($value, $label);
    }
}
