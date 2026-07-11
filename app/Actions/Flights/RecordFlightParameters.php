<?php

namespace App\Actions\Flights;

use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RecordFlightParameters
{
    public function handle(User $actor, Flight $flight, FlightParameterData $data): Flight
    {
        Gate::forUser($actor)->authorize('recordParameters', $flight);

        $this->assertChronology($data);
        $this->assertCounterPair('Hobbs', $data->hobbsStart, $data->hobbsEnd);
        $this->assertCounterPair('Flight', $data->flightStart, $data->flightEnd);
        $this->assertDecimal('Fuel before', $data->fuelBefore);
        $this->assertDecimal('Fuel after', $data->fuelAfter);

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
        $this->assertDecimal("{$label} start", $start);
        $this->assertDecimal("{$label} end", $end);

        if ($start !== null && $end !== null && $this->decimalCents($end) < $this->decimalCents($start)) {
            throw new InvalidArgumentException("{$label} end cannot be lower than {$label} start.");
        }
    }

    private function assertDecimal(string $label, ?string $value): void
    {
        if ($value !== null && preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) !== 1) {
            throw new InvalidArgumentException("{$label} must be a non-negative decimal with up to two decimals.");
        }
    }

    private function decimalCents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
