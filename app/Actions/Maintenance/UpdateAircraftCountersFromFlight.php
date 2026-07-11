<?php

namespace App\Actions\Maintenance;

use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\FlightParameter;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateAircraftCountersFromFlight
{
    public function handle(Flight $flight): Aircraft
    {
        $flight->loadMissing(['parameters']);

        $this->assertRecordedCounters($flight->parameters);

        return DB::transaction(function () use ($flight): Aircraft {
            $aircraft = Aircraft::query()
                ->lockForUpdate()
                ->findOrFail($flight->aircraft_id);

            $currentHobbs = DecimalQuantity::fromString((string) $aircraft->current_hobbs_hours, 'Aircraft Hobbs');
            $currentFlight = DecimalQuantity::fromString((string) $aircraft->current_flight_hours, 'Aircraft Flight');
            $recordedHobbs = DecimalQuantity::fromString((string) $flight->parameters->hobbs_end, 'Recorded Hobbs end');
            $recordedFlight = DecimalQuantity::fromString((string) $flight->parameters->flight_end, 'Recorded Flight end');

            $nextHobbs = $recordedHobbs->isGreaterThan($currentHobbs) ? $recordedHobbs : $currentHobbs;
            $nextFlight = $recordedFlight->isGreaterThan($currentFlight) ? $recordedFlight : $currentFlight;

            if ($nextHobbs->value !== (string) $aircraft->current_hobbs_hours
                || $nextFlight->value !== (string) $aircraft->current_flight_hours) {
                $aircraft->forceFill([
                    'current_hobbs_hours' => $nextHobbs->value,
                    'current_flight_hours' => $nextFlight->value,
                ])->save();
            }

            return $aircraft->refresh();
        });
    }

    private function assertRecordedCounters(?FlightParameter $parameters): void
    {
        if (! $parameters instanceof FlightParameter
            || $parameters->hobbs_end === null
            || $parameters->flight_end === null) {
            throw new InvalidArgumentException('Recorded flight counters are required before aircraft counters update.');
        }
    }
}
