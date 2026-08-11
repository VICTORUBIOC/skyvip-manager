<?php

namespace App\Services\Scheduling;

use App\Enums\Flights\FlightStatus;
use App\Exceptions\FlightConflictException;
use App\Models\Flight;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class FlightConflictDetector
{
    public function assertNoConflicts(FlightData $data, ?int $exceptFlightId = null, bool $lockForUpdate = false): void
    {
        $this->assertNoConflictsExcluding(
            data: $data,
            exceptFlightIds: $exceptFlightId === null ? [] : [$exceptFlightId],
            lockForUpdate: $lockForUpdate,
        );
    }

    /**
     * @param  list<int>  $exceptFlightIds
     */
    public function assertNoConflictsExcluding(FlightData $data, array $exceptFlightIds = [], bool $lockForUpdate = false): void
    {
        $start = CarbonImmutable::instance($data->scheduledDepartureAt)->utc();
        $end = CarbonImmutable::instance($data->scheduledArrivalAt ?? $data->scheduledDepartureAt)->utc();

        $aircraftConflict = $this->overlappingFlights($start, $end, $exceptFlightIds, $lockForUpdate)
            ->where('aircraft_id', $data->aircraftId)
            ->first();

        if ($aircraftConflict instanceof Flight) {
            throw FlightConflictException::aircraft($aircraftConflict->id);
        }

        if ($data->pilotId !== null) {
            $pilotConflict = $this->overlappingFlights($start, $end, $exceptFlightIds, $lockForUpdate)
                ->where('pilot_id', $data->pilotId)
                ->first();

            if ($pilotConflict instanceof Flight) {
                throw FlightConflictException::pilot($pilotConflict->id);
            }
        }

        if ($data->instructorId !== null) {
            $instructorConflict = $this->overlappingFlights($start, $end, $exceptFlightIds, $lockForUpdate)
                ->where('instructor_id', $data->instructorId)
                ->first();

            if ($instructorConflict instanceof Flight) {
                throw FlightConflictException::instructor($instructorConflict->id);
            }
        }
    }

    private function overlappingFlights(
        CarbonImmutable $start,
        CarbonImmutable $end,
        array $exceptFlightIds,
        bool $lockForUpdate,
    ): Builder {
        return Flight::query()
            ->when($exceptFlightIds !== [], fn (Builder $query) => $query->whereNotIn('id', $exceptFlightIds))
            ->when($lockForUpdate, fn (Builder $query) => $query->lockForUpdate())
            ->whereNotIn('status', [
                FlightStatus::Cancelled->value,
                FlightStatus::Closed->value,
            ])
            ->where('scheduled_departure_at', '<', $end)
            ->where(function (Builder $query) use ($start) {
                $query
                    ->whereNull('scheduled_arrival_at')
                    ->orWhere('scheduled_arrival_at', '>', $start);
            });
    }
}
