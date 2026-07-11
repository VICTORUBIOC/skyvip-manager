<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Alert;
use App\Models\Flight;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class OperationsDashboard extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Operaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.operations-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewOperations->value;
    }

    public function getTitle(): string
    {
        return 'Operaciones';
    }

    /**
     * @return array<int, array{label: string, value: int|string, tone: string}>
     */
    public function summaryItems(): array
    {
        $today = now(config('app.timezone'))->toDateString();
        $activeAircraft = Aircraft::where('is_active', true)->count();
        $totalAircraft = Aircraft::count();

        return [
            [
                'label' => 'Vuelos hoy',
                'value' => Flight::whereDate('scheduled_departure_at', $today)->count(),
                'tone' => 'primary',
            ],
            [
                'label' => 'Programados',
                'value' => Flight::where('status', FlightStatus::Scheduled->value)->count(),
                'tone' => 'neutral',
            ],
            [
                'label' => 'En operacion',
                'value' => Flight::where('status', FlightStatus::InProgress->value)->count(),
                'tone' => 'warning',
            ],
            [
                'label' => 'Completados',
                'value' => Flight::where('status', FlightStatus::Completed->value)->count(),
                'tone' => 'success',
            ],
            [
                'label' => 'Criticas abiertas',
                'value' => Alert::where('status', AlertStatus::Open->value)
                    ->where('severity', AlertSeverity::Critical->value)
                    ->count(),
                'tone' => 'danger',
            ],
            [
                'label' => 'Flota disponible',
                'value' => "{$activeAircraft}/{$totalAircraft}",
                'tone' => 'primary',
            ],
        ];
    }

    /**
     * @return Collection<int, Flight>
     */
    public function todayFlights(): Collection
    {
        return Flight::query()
            ->with(['aircraft', 'route'])
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
            ->orderBy('scheduled_departure_at')
            ->limit(6)
            ->get();
    }

    /**
     * @return Collection<int, Alert>
     */
    public function criticalAlerts(): Collection
    {
        return Alert::query()
            ->with(['flight', 'aircraft'])
            ->where('status', AlertStatus::Open->value)
            ->where('severity', AlertSeverity::Critical->value)
            ->latest()
            ->limit(5)
            ->get();
    }
}
