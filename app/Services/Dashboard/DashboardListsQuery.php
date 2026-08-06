<?php

namespace App\Services\Dashboard;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Alert;
use App\Models\Flight;
use App\ValueObjects\DashboardPeriod;
use Carbon\CarbonInterface;

final class DashboardListsQuery
{
    /**
     * @return array<int, array<string, string|int|null>>
     */
    public function upcomingFlights(?int $userId = null, bool $assignedOnly = false): array
    {
        return Flight::query()
            ->with(['aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'pilot'])
            ->when($assignedOnly && $userId !== null, function ($query) use ($userId): void {
                $query->where(function ($nested) use ($userId): void {
                    $nested->whereHas('pilot', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId))
                        ->orWhereHas('instructor', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId));
                });
            })
            ->where('scheduled_departure_at', '>=', now())
            ->whereNotIn('status', [
                FlightStatus::Cancelled->value,
                FlightStatus::Closed->value,
            ])
            ->orderBy('scheduled_departure_at')
            ->limit(5)
            ->get()
            ->map(fn (Flight $flight): array => $this->flightRow($flight))
            ->all();
    }

    /**
     * @return array<int, array<string, string|int|null>>
     */
    public function todayFlights(?int $userId = null, bool $assignedOnly = false): array
    {
        $today = now(config('app.timezone'))->toDateString();

        return Flight::query()
            ->with(['aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'pilot'])
            ->when($assignedOnly && $userId !== null, function ($query) use ($userId): void {
                $query->where(function ($nested) use ($userId): void {
                    $nested->whereHas('pilot', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId))
                        ->orWhereHas('instructor', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId));
                });
            })
            ->whereDate('scheduled_departure_at', $today)
            ->orderBy('scheduled_departure_at')
            ->limit(6)
            ->get()
            ->map(fn (Flight $flight): array => $this->flightRow($flight))
            ->all();
    }

    /**
     * @return array<int, array<string, string|int|null>>
     */
    public function flightsInPeriod(DashboardPeriod $period, ?int $userId = null, bool $assignedOnly = false): array
    {
        return Flight::query()
            ->with(['aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'pilot'])
            ->when($assignedOnly && $userId !== null, function ($query) use ($userId): void {
                $query->where(function ($nested) use ($userId): void {
                    $nested->whereHas('pilot', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId))
                        ->orWhereHas('instructor', fn ($pilotQuery) => $pilotQuery->where('user_id', $userId));
                });
            })
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->orderBy('scheduled_departure_at')
            ->limit(6)
            ->get()
            ->map(fn (Flight $flight): array => $this->flightRow($flight))
            ->all();
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    public function openAlerts(?int $assignedToUserId = null): array
    {
        return Alert::query()
            ->with(['flight', 'aircraft'])
            ->where('status', AlertStatus::Open->value)
            ->when($assignedToUserId !== null, fn ($query) => $query->where('assigned_to_user_id', $assignedToUserId))
            ->orderByRaw("case severity when 'critical' then 0 when 'high' then 1 when 'warning' then 1 when 'medium' then 2 else 3 end")
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Alert $alert): array => [
                'title' => $alert->title,
                'message' => $alert->message,
                'severity' => $this->severityLabel($alert->severity),
                'tone' => $this->severityTone($alert->severity),
                'context' => $alert->aircraft?->registration ?? ($alert->flight_id ? 'Vuelo #'.$alert->flight_id : 'Sin vinculo'),
                'date' => $alert->created_at?->timezone(config('app.timezone'))->format('d/m H:i'),
            ])
            ->all();
    }

    /**
     * @return array<string, string|int|null>
     */
    private function flightRow(Flight $flight): array
    {
        return [
            'id' => $flight->id,
            'url' => FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false),
            'origin' => $flight->route?->originAirport?->code ?? 'Origen pendiente',
            'destination' => $flight->route?->destinationAirport?->code ?? 'Destino pendiente',
            'route' => $flight->route?->name ?? 'Ruta pendiente',
            'aircraft' => $flight->aircraft?->registration ?? 'Aeronave pendiente',
            'model' => $flight->aircraft?->aircraftModel?->name ?? 'Modelo pendiente',
            'date' => $this->formatDate($flight->scheduled_departure_at),
            'time' => $flight->scheduled_departure_at?->timezone(config('app.timezone'))->format('H:i') ?? '--:--',
            'pilot' => $flight->pilot?->name ?? 'Piloto pendiente',
            'status' => $this->statusLabel($flight->status),
            'status_tone' => $this->statusTone($flight->status),
        ];
    }

    private function formatDate(?CarbonInterface $date): string
    {
        return $date?->timezone(config('app.timezone'))->format('d/m/Y') ?? 'Fecha pendiente';
    }

    private function statusLabel(?FlightStatus $status): string
    {
        return $status?->label() ?? 'Sin estado';
    }

    private function statusTone(?FlightStatus $status): string
    {
        return match ($status) {
            FlightStatus::Authorized, FlightStatus::InFlight => 'primary',
            FlightStatus::PostFlight, FlightStatus::OperationallyClosed, FlightStatus::Closed => 'success',
            FlightStatus::Cancelled => 'danger',
            default => 'warning',
        };
    }

    private function severityLabel(?AlertSeverity $severity): string
    {
        return match ($severity) {
            AlertSeverity::Critical => 'Critica',
            AlertSeverity::High, AlertSeverity::Warning => 'Alta',
            AlertSeverity::Medium => 'Media',
            AlertSeverity::Info => 'Informativa',
            default => 'Informativa',
        };
    }

    private function severityTone(?AlertSeverity $severity): string
    {
        return match ($severity) {
            AlertSeverity::Critical => 'danger',
            AlertSeverity::High, AlertSeverity::Warning, AlertSeverity::Medium => 'warning',
            default => 'primary',
        };
    }
}
