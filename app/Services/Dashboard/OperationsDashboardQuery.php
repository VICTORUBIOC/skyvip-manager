<?php

namespace App\Services\Dashboard;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;

final readonly class OperationsDashboardQuery
{
    public function __construct(
        private DashboardListsQuery $listsQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $fleet = $this->fleetSummaryQuery->get();

        return [
            'title' => 'Dashboard Operaciones',
            'subtitle' => 'Agenda, vuelos activos, cierres pendientes y estado de flota.',
            'kpis' => [
                [
                    'label' => 'Vuelos programados hoy',
                    'value' => (string) $this->scheduledToday(),
                    'meta' => 'Agenda operacional del dia',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-calendar-days',
                    'tooltip' => 'Vuelos con salida programada para hoy.',
                ],
                [
                    'label' => 'Vuelos activos',
                    'value' => (string) $this->activeToday(),
                    'meta' => 'Programado, autorizado, en vuelo o aterrizado',
                    'tone' => 'success',
                    'icon' => 'heroicon-o-paper-airplane',
                    'tooltip' => 'Estados operativos equivalentes definidos por el MVP.',
                ],
                [
                    'label' => 'Pendientes de cierre',
                    'value' => (string) $this->pendingClosure(),
                    'meta' => 'Cierre operacional o administrativo',
                    'tone' => 'warning',
                    'icon' => 'heroicon-o-clipboard-document-check',
                    'tooltip' => 'Vuelos completados o cerrados operacionalmente que aun requieren cierre.',
                ],
                [
                    'label' => 'Aeronaves disponibles',
                    'value' => (string) $fleet['available'],
                    'meta' => $fleet['total'].' aeronaves registradas',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-wrench-screwdriver',
                    'tooltip' => 'Disponibilidad derivada de actividad, mantenimiento y bloqueos abiertos.',
                ],
            ],
            'primary_panel' => [
                'type' => 'agenda',
                'title' => 'Agenda del dia',
                'items' => $this->listsQuery->todayFlights(),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fleet' => $fleet,
        ];
    }

    private function scheduledToday(): int
    {
        return Flight::query()
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
            ->count();
    }

    private function activeToday(): int
    {
        return Flight::query()
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
            ->whereIn('status', [
                FlightStatus::Scheduled->value,
                FlightStatus::PreFlight->value,
                FlightStatus::Authorized->value,
                FlightStatus::InFlight->value,
                FlightStatus::Landed->value,
                FlightStatus::PostFlight->value,
            ])
            ->count();
    }

    private function pendingClosure(): int
    {
        return Flight::query()
            ->whereIn('status', [
                FlightStatus::PostFlight->value,
                FlightStatus::OperationallyClosed->value,
            ])
            ->count();
    }
}
