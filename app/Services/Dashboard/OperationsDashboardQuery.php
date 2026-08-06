<?php

namespace App\Services\Dashboard;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\ValueObjects\DashboardPeriod;

final readonly class OperationsDashboardQuery
{
    public function __construct(
        private DashboardListsQuery $listsQuery,
        private FuelConsumptionTrendQuery $fuelTrendQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(?DashboardPeriod $period = null): array
    {
        $period ??= DashboardPeriod::fromInput('day', DashboardPeriod::defaultInputFor('day'));
        $fleet = $this->fleetSummaryQuery->get();

        return [
            'title' => 'Dashboard Operaciones',
            'subtitle' => 'Agenda, vuelos activos, cierres pendientes y estado de flota del período seleccionado.',
            'period_filter' => ['enabled' => true, 'label' => $period->label()],
            'kpis' => [
                [
                    'label' => 'Vuelos programados',
                    'value' => (string) $this->scheduledForPeriod($period),
                    'meta' => 'Agenda operacional del período',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-calendar-days',
                    'tooltip' => 'Vuelos con salida programada para hoy.',
                ],
                [
                    'label' => 'Vuelos activos',
                    'value' => (string) $this->activeForPeriod($period),
                    'meta' => 'Programado, autorizado, en vuelo o aterrizado',
                    'tone' => 'success',
                    'icon' => 'heroicon-o-paper-airplane',
                    'tooltip' => 'Estados operativos equivalentes definidos por el MVP.',
                ],
                [
                    'label' => 'Pendientes de cierre',
                    'value' => (string) $this->pendingClosureForPeriod($period),
                    'meta' => 'Cierre operacional o administrativo del período',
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
                'title' => 'Agenda del período',
                'items' => $this->listsQuery->flightsInPeriod($period),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fuel_consumption' => $this->fuelTrendQuery->get($period),
            'fleet' => $fleet,
        ];
    }

    private function scheduledForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->count();
    }

    private function activeForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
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

    private function pendingClosureForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->whereIn('status', [
                FlightStatus::PostFlight->value,
                FlightStatus::OperationallyClosed->value,
            ])
            ->count();
    }
}
