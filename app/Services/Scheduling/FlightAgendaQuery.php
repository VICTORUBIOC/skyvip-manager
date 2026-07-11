<?php

namespace App\Services\Scheduling;

use App\Models\Flight;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FlightAgendaQuery
{
    /**
     * @return Collection<int, Flight>
     */
    public function forDay(CarbonImmutable $date): Collection
    {
        return $this->between(
            $date->startOfDay(),
            $date->endOfDay(),
        );
    }

    /**
     * @return Collection<int, Flight>
     */
    public function forWeek(CarbonImmutable $date): Collection
    {
        return $this->between(
            $date->startOfWeek(),
            $date->endOfWeek(),
        );
    }

    /**
     * @return Collection<int, Flight>
     */
    private function between(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return Flight::query()
            ->with(['aircraft', 'customer', 'route', 'flightType', 'pilot', 'instructor'])
            ->whereBetween('scheduled_departure_at', [$start->utc(), $end->utc()])
            ->orderBy('scheduled_departure_at')
            ->get();
    }
}
