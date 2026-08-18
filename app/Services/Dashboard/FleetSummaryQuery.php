<?php

namespace App\Services\Dashboard;

use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Aircraft;
use App\Models\MaintenanceEvent;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class FleetSummaryQuery
{
    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $aircraft = Aircraft::query()
            ->with(['aircraftModel', 'maintenanceEvents' => function ($query): void {
                $query->where('status', MaintenanceEventStatus::Open->value)
                    ->orderByRaw('due_on is null')
                    ->orderBy('due_on')
                    ->orderBy('id');
            }, 'maintenanceEvents.rule'])
            ->orderBy('registration')
            ->get();

        $inFlightIds = $this->inFlightAircraftIds();
        $blockedIds = $this->maintenanceAircraftIds(blocking: true);
        $maintenanceIds = $this->maintenanceAircraftIds(blocking: false);
        $activeIds = $aircraft->where('is_active', true)->pluck('id');
        $blockedOrInactive = $blockedIds->count() + $aircraft->where('is_active', false)->count();

        $available = $activeIds
            ->diff($inFlightIds)
            ->diff($blockedIds)
            ->diff($maintenanceIds)
            ->count();
        $segments = $this->donutSegments($aircraft->count(), $available, $inFlightIds->count(), $maintenanceIds->count(), $blockedOrInactive);

        return [
            'total' => $aircraft->count(),
            'in_flight' => $inFlightIds->count(),
            'available' => $available,
            'maintenance' => $maintenanceIds->count(),
            'blocked' => $blockedOrInactive,
            'donut' => $segments,
            'donut_gradient' => $this->donutGradient($segments),
            'aircraft' => $this->aircraftRows($aircraft, $inFlightIds, $blockedIds, $maintenanceIds),
            'filters' => $aircraft->map(fn (Aircraft $aircraft): array => [
                'id' => $aircraft->id,
                'registration' => $aircraft->registration,
            ])->values()->all(),
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function inFlightAircraftIds(): Collection
    {
        return Aircraft::query()
            ->whereHas('flights', fn ($query) => $query->where('status', FlightStatus::InFlight->value))
            ->pluck('id');
    }

    /**
     * @return Collection<int, int>
     */
    private function maintenanceAircraftIds(bool $blocking): Collection
    {
        return MaintenanceEvent::query()
            ->where('status', MaintenanceEventStatus::Open->value)
            ->whereHas('rule', fn ($query) => $query->where('blocks_aircraft', $blocking))
            ->distinct('aircraft_id')
            ->pluck('aircraft_id');
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function donutSegments(int $total, int $available, int $inFlight, int $maintenance, int $blocked): array
    {
        $divisor = max(1, $total);

        $segments = [
            ['label' => 'Disponibles', 'value' => $available, 'width' => intdiv($available * 100, $divisor), 'tone' => 'success'],
            ['label' => 'En vuelo', 'value' => $inFlight, 'width' => intdiv($inFlight * 100, $divisor), 'tone' => 'primary'],
            ['label' => 'Mantenimiento', 'value' => $maintenance, 'width' => intdiv($maintenance * 100, $divisor), 'tone' => 'warning'],
            ['label' => 'Bloqueadas', 'value' => $blocked, 'width' => intdiv($blocked * 100, $divisor), 'tone' => 'danger'],
        ];

        $cursor = 0;

        return array_map(function (array $segment) use (&$cursor): array {
            $start = $cursor;
            $cursor += $segment['width'];

            return $segment + ['start' => $start, 'end' => min(100, $cursor)];
        }, $segments);
    }

    /**
     * @param  EloquentCollection<int, Aircraft>  $aircraft
     * @param  Collection<int, int>  $inFlightIds
     * @param  Collection<int, int>  $blockedIds
     * @param  Collection<int, int>  $maintenanceIds
     * @return array<int, array<string, string>>
     */
    private function aircraftRows(EloquentCollection $aircraft, Collection $inFlightIds, Collection $blockedIds, Collection $maintenanceIds): array
    {
        return $aircraft->take(5)
            ->map(function (Aircraft $aircraft) use ($inFlightIds, $blockedIds, $maintenanceIds): array {
                $event = $aircraft->maintenanceEvents->first();

                return [
                    'registration' => $aircraft->registration,
                    'model' => trim(($aircraft->aircraftModel?->manufacturer ?? '').' '.($aircraft->aircraftModel?->name ?? '')) ?: 'Modelo pendiente',
                    'status' => $this->statusLabel($aircraft, $inFlightIds, $blockedIds, $maintenanceIds),
                    'status_tone' => $this->statusTone($aircraft, $inFlightIds, $blockedIds, $maintenanceIds),
                    'hobbs' => (string) $aircraft->current_hobbs_hours,
                    'flight' => (string) $aircraft->current_flight_hours,
                    'next_maintenance' => $event?->title ?? 'Sin evento abierto',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, int|string>>  $segments
     */
    private function donutGradient(array $segments): string
    {
        $stops = array_map(function (array $segment): string {
            $color = match ($segment['tone']) {
                'success' => 'var(--skyvip-success)',
                'warning' => 'var(--skyvip-warning)',
                'danger' => 'var(--skyvip-danger)',
                default => 'var(--skyvip-primary)',
            };

            return $color.' '.$segment['start'].'% '.$segment['end'].'%';
        }, $segments);

        return implode(', ', $stops) ?: 'var(--skyvip-border) 0% 100%';
    }

    /**
     * @param  Collection<int, int>  $inFlightIds
     * @param  Collection<int, int>  $blockedIds
     * @param  Collection<int, int>  $maintenanceIds
     */
    private function statusLabel(Aircraft $aircraft, Collection $inFlightIds, Collection $blockedIds, Collection $maintenanceIds): string
    {
        if (! $aircraft->is_active || $blockedIds->contains($aircraft->id)) {
            return 'Bloqueada';
        }

        if ($inFlightIds->contains($aircraft->id)) {
            return 'En vuelo';
        }

        if ($maintenanceIds->contains($aircraft->id)) {
            return 'Mantenimiento';
        }

        return 'Disponible';
    }

    /**
     * @param  Collection<int, int>  $inFlightIds
     * @param  Collection<int, int>  $blockedIds
     * @param  Collection<int, int>  $maintenanceIds
     */
    private function statusTone(Aircraft $aircraft, Collection $inFlightIds, Collection $blockedIds, Collection $maintenanceIds): string
    {
        return match ($this->statusLabel($aircraft, $inFlightIds, $blockedIds, $maintenanceIds)) {
            'Bloqueada' => 'danger',
            'En vuelo' => 'primary',
            'Mantenimiento' => 'warning',
            default => 'success',
        };
    }
}
