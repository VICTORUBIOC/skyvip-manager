<?php

namespace App\Services\Dashboard;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Alert;
use App\Models\MaintenanceEvent;

final readonly class MaintenanceDashboardQuery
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
            'title' => 'Dashboard Mantenimiento',
            'subtitle' => 'Disponibilidad, eventos abiertos y novedades criticas.',
            'kpis' => [
                [
                    'label' => 'Aeronaves disponibles',
                    'value' => (string) $fleet['available'],
                    'meta' => $fleet['total'].' aeronaves registradas',
                    'tone' => 'success',
                    'icon' => 'heroicon-o-wrench-screwdriver',
                    'tooltip' => 'Disponibilidad demo derivada de actividad y eventos abiertos.',
                ],
                [
                    'label' => 'Mantenimientos proximos',
                    'value' => (string) $this->upcomingMaintenance(),
                    'meta' => 'Eventos abiertos con fecha futura',
                    'tone' => 'warning',
                    'icon' => 'heroicon-o-calendar-days',
                    'tooltip' => 'No define frecuencias reales; solo muestra eventos ya generados.',
                ],
                [
                    'label' => 'Mantenimientos vencidos',
                    'value' => (string) $this->overdueMaintenance(),
                    'meta' => 'Eventos abiertos con fecha vencida',
                    'tone' => 'danger',
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'tooltip' => 'Basado en eventos existentes, sin inventar parametros de mantenimiento.',
                ],
                [
                    'label' => 'Novedades criticas abiertas',
                    'value' => (string) $this->criticalAlerts(),
                    'meta' => 'Alertas sin resolver',
                    'tone' => 'danger',
                    'icon' => 'heroicon-o-bell-alert',
                    'tooltip' => 'Alertas criticas abiertas relacionadas con la operacion.',
                ],
            ],
            'primary_panel' => [
                'type' => 'maintenance',
                'title' => 'Eventos de mantenimiento',
                'items' => $this->openMaintenanceEvents(),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fleet' => $fleet,
        ];
    }

    private function upcomingMaintenance(): int
    {
        return MaintenanceEvent::query()
            ->where('status', MaintenanceEventStatus::Open->value)
            ->whereDate('due_on', '>=', now(config('app.timezone'))->toDateString())
            ->count();
    }

    private function overdueMaintenance(): int
    {
        return MaintenanceEvent::query()
            ->where('status', MaintenanceEventStatus::Open->value)
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', now(config('app.timezone'))->toDateString())
            ->count();
    }

    private function criticalAlerts(): int
    {
        return Alert::query()
            ->where('status', AlertStatus::Open->value)
            ->where('severity', AlertSeverity::Critical->value)
            ->count();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function openMaintenanceEvents(): array
    {
        return MaintenanceEvent::query()
            ->with(['aircraft', 'rule'])
            ->where('status', MaintenanceEventStatus::Open->value)
            ->orderByRaw('due_on is null')
            ->orderBy('due_on')
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->map(fn (MaintenanceEvent $event): array => [
                'title' => $event->title,
                'aircraft' => $event->aircraft?->registration ?? 'Aeronave pendiente',
                'status' => $event->rule?->blocks_aircraft ? 'Bloqueante' : 'Abierto',
                'status_tone' => $event->rule?->blocks_aircraft ? 'danger' : 'warning',
                'due' => $event->due_on?->format('d/m/Y') ?? 'Sin fecha',
                'counters' => 'H '.$this->formatDecimal($event->due_hobbs_hours).' / F '.$this->formatDecimal($event->due_flight_hours),
            ])
            ->all();
    }

    private function formatDecimal(?string $amount): string
    {
        return $amount ?? '--';
    }
}
