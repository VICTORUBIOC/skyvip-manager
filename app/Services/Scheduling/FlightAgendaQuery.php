<?php

namespace App\Services\Scheduling;

use App\Enums\Access\RoleName;
use App\Models\Flight;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FlightAgendaQuery
{
    /**
     * @return Collection<int, Flight>
     */
    public function forDay(CarbonImmutable $date, ?User $user = null): Collection
    {
        return $this->between(
            $date->startOfDay(),
            $date->endOfDay(),
            $user,
        );
    }

    /**
     * @return Collection<int, Flight>
     */
    public function forWeek(CarbonImmutable $date, ?User $user = null): Collection
    {
        return $this->between(
            $date->startOfWeek(),
            $date->endOfWeek(),
            $user,
        );
    }

    /**
     * @return Collection<int, Flight>
     */
    private function between(CarbonImmutable $start, CarbonImmutable $end, ?User $user): Collection
    {
        return Flight::query()
            ->with(['aircraft', 'customer', 'route', 'flightType', 'pilot', 'instructor'])
            ->when($user !== null, fn (Builder $query) => $this->visibleTo($query, $user))
            ->whereBetween('scheduled_departure_at', [$start->utc(), $end->utc()])
            ->orderBy('scheduled_departure_at')
            ->get();
    }

    private function visibleTo(Builder $query, User $user): void
    {
        if ($user->hasAnyRole([RoleName::Administrator->value, RoleName::Management->value, RoleName::Operations->value])) {
            return;
        }

        $pilotId = $user->pilot?->id;

        $query->where(function (Builder $query) use ($pilotId) {
            $query
                ->where('pilot_id', $pilotId)
                ->orWhere('instructor_id', $pilotId);
        });
    }
}
