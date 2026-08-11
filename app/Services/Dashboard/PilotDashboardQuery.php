<?php

namespace App\Services\Dashboard;

use App\Enums\Checklists\ChecklistStatus;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\Pilot;
use App\Models\StudentEnrollment;
use App\Models\StudentFlightCredit;
use App\Models\User;
use Illuminate\Support\Collection;

final readonly class PilotDashboardQuery
{
    public function __construct(
        private DashboardListsQuery $listsQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(User $user): array
    {
        $isInstructor = $this->hasInstructorAssignments($user);
        $flightIds = $this->assignedFlightIds($user);

        return [
            'title' => $isInstructor ? 'Dashboard Instructor' : 'Dashboard Piloto',
            'subtitle' => 'Asignaciones, checklists y horas del periodo.',
            'kpis' => $isInstructor ? $this->instructorKpis($user, $flightIds) : $this->pilotKpis($user, $flightIds),
            'primary_panel' => [
                'type' => 'agenda',
                'title' => 'Asignaciones de hoy',
                'items' => $this->listsQuery->todayFlights($user->id, assignedOnly: true),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights($user->id, assignedOnly: true),
            'alerts' => $this->listsQuery->openAlerts($user->id),
            'fleet' => $this->fleetSummaryQuery->get(),
        ];
    }

    /**
     * @param  Collection<int, int>  $flightIds
     * @return array<int, array<string, string>>
     */
    private function pilotKpis(User $user, Collection $flightIds): array
    {
        return [
            [
                'label' => 'Proximo vuelo',
                'value' => $this->nextFlightTime($user),
                'meta' => 'Asignacion mas cercana',
                'tone' => 'primary',
                'icon' => 'heroicon-o-paper-airplane',
                'tooltip' => 'Primer vuelo futuro asignado al piloto.',
            ],
            [
                'label' => 'Vuelos asignados hoy',
                'value' => (string) count($this->listsQuery->todayFlights($user->id, assignedOnly: true)),
                'meta' => 'Como piloto o instructor',
                'tone' => 'success',
                'icon' => 'heroicon-o-calendar-days',
                'tooltip' => 'Vuelos del dia donde el usuario esta asignado.',
            ],
            [
                'label' => 'Checklists pendientes',
                'value' => (string) $this->pendingChecklists($flightIds),
                'meta' => 'Antes del cierre',
                'tone' => 'warning',
                'icon' => 'heroicon-o-clipboard-document-list',
                'tooltip' => 'Checklists asignados a vuelos del usuario que no estan completados.',
            ],
            [
                'label' => 'Horas Hobbs periodo',
                'value' => $this->hoursFromMinutes($this->assignedHobbsMinutes($flightIds)),
                'meta' => 'Mes visible actual',
                'tone' => 'primary',
                'icon' => 'heroicon-o-clock',
                'tooltip' => 'Horas Hobbs registradas en vuelos asignados durante el periodo.',
            ],
        ];
    }

    /**
     * @param  Collection<int, int>  $flightIds
     * @return array<int, array<string, string>>
     */
    private function instructorKpis(User $user, Collection $flightIds): array
    {
        return [
            [
                'label' => 'Proximo vuelo',
                'value' => $this->nextFlightTime($user),
                'meta' => 'Asignacion mas cercana',
                'tone' => 'primary',
                'icon' => 'heroicon-o-paper-airplane',
                'tooltip' => 'Primer vuelo futuro asignado al instructor.',
            ],
            [
                'label' => 'Estudiantes activos',
                'value' => (string) StudentEnrollment::query()->where('status', 'active')->count(),
                'meta' => 'Matriculas vigentes',
                'tone' => 'success',
                'icon' => 'heroicon-o-academic-cap',
                'tooltip' => 'Matriculas activas disponibles en la escuela.',
            ],
            [
                'label' => 'Horas acreditadas periodo',
                'value' => $this->creditedHoursThisMonth(),
                'meta' => 'Mes visible actual',
                'tone' => 'primary',
                'icon' => 'heroicon-o-clock',
                'tooltip' => 'Horas acreditadas a estudiantes durante el periodo.',
            ],
            [
                'label' => 'Checklists pendientes',
                'value' => (string) $this->pendingChecklists($flightIds),
                'meta' => 'Vuelos asignados',
                'tone' => 'warning',
                'icon' => 'heroicon-o-clipboard-document-list',
                'tooltip' => 'Checklists de vuelos asignados que no estan completados.',
            ],
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function assignedFlightIds(User $user): Collection
    {
        $pilot = Pilot::query()->where('user_id', $user->id)->first();

        if (! $pilot instanceof Pilot) {
            return collect();
        }

        return Flight::query()
            ->where(function ($query) use ($pilot): void {
                $query->where('pilot_id', $pilot->id)
                    ->orWhere('instructor_id', $pilot->id);
            })
            ->pluck('id');
    }

    private function hasInstructorAssignments(User $user): bool
    {
        $pilotId = Pilot::query()
            ->where('user_id', $user->id)
            ->value('id');

        return $pilotId !== null
            && Flight::query()->where('instructor_id', $pilotId)->exists();
    }

    private function nextFlightTime(User $user): string
    {
        $flight = $this->listsQuery->upcomingFlights($user->id, assignedOnly: true)[0] ?? null;

        if (! is_array($flight)) {
            return 'Sin vuelo';
        }

        return $flight['date'].' '.$flight['time'];
    }

    /**
     * @param  Collection<int, int>  $flightIds
     */
    private function pendingChecklists(Collection $flightIds): int
    {
        if ($flightIds->isEmpty()) {
            return 0;
        }

        return FlightChecklist::query()
            ->whereIn('flight_id', $flightIds)
            ->where('status', '!=', ChecklistStatus::Completed->value)
            ->count();
    }

    /**
     * @param  Collection<int, int>  $flightIds
     */
    private function assignedHobbsMinutes(Collection $flightIds): int
    {
        if ($flightIds->isEmpty()) {
            return 0;
        }

        return Flight::query()
            ->with('parameters')
            ->whereIn('id', $flightIds)
            ->whereBetween('scheduled_departure_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->get()
            ->sum(fn (Flight $flight): int => (int) ($flight->parameters?->hobbs_minutes ?? 0));
    }

    private function creditedHoursThisMonth(): string
    {
        $cents = StudentFlightCredit::query()
            ->whereBetween('credited_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->get()
            ->sum(function (StudentFlightCredit $credit): int {
                [$whole, $fraction] = array_pad(explode('.', (string) $credit->credited_flight_hours, 2), 2, '0');

                return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
            });

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0');
    }

    private function hoursFromMinutes(int $minutes): string
    {
        $hundredths = intdiv(($minutes * 100) + 30, 60);

        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0');
    }
}
