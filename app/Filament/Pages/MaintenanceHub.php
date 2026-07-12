<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Alert;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class MaintenanceHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Mantenimiento';

    protected static string|UnitEnum|null $navigationGroup = 'Tecnico';

    protected static ?int $navigationSort = 50;

    protected string $view = 'filament.pages.maintenance-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewMaintenance->value;
    }

    public function getTitle(): string
    {
        return 'Mantenimiento';
    }

    /**
     * @return array<int, array{label: string, value: int|string, tone: string}>
     */
    public function summaryItems(): array
    {
        return [
            [
                'label' => 'Proximos eventos',
                'value' => MaintenanceEvent::where('status', MaintenanceEventStatus::Open->value)->count(),
                'tone' => 'primary',
            ],
            [
                'label' => 'Aeronaves bloqueadas',
                'value' => $this->blockedAircraftCount(),
                'tone' => 'danger',
            ],
            [
                'label' => 'Alertas severidad',
                'value' => $this->alertSeveritySummary(),
                'tone' => 'warning',
            ],
            [
                'label' => 'Contadores demo',
                'value' => $this->counterSummary(),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Reglas activas',
                'value' => MaintenanceRule::where('is_active', true)->count(),
                'tone' => 'neutral',
            ],
        ];
    }

    /**
     * @return Collection<int, MaintenanceEvent>
     */
    public function openEvents(): Collection
    {
        return MaintenanceEvent::query()
            ->with(['aircraft', 'rule'])
            ->where('status', MaintenanceEventStatus::Open->value)
            ->orderByRaw('due_on is null')
            ->orderBy('due_on')
            ->orderBy('id')
            ->limit(6)
            ->get();
    }

    private function blockedAircraftCount(): int
    {
        return MaintenanceEvent::query()
            ->where('status', MaintenanceEventStatus::Open->value)
            ->whereHas('rule', fn ($query) => $query->where('blocks_aircraft', true))
            ->distinct('aircraft_id')
            ->count('aircraft_id');
    }

    private function alertSeveritySummary(): string
    {
        $critical = Alert::where('status', AlertStatus::Open->value)
            ->where('severity', AlertSeverity::Critical->value)
            ->count();
        $warning = Alert::where('status', AlertStatus::Open->value)
            ->where('severity', AlertSeverity::Warning->value)
            ->count();
        $info = Alert::where('status', AlertStatus::Open->value)
            ->where('severity', AlertSeverity::Info->value)
            ->count();

        return "C{$critical}/W{$warning}/I{$info}";
    }

    private function counterSummary(): string
    {
        $hobbs = 0;
        $flight = 0;

        Aircraft::query()
            ->get(['current_hobbs_hours', 'current_flight_hours'])
            ->each(function (Aircraft $aircraft) use (&$hobbs, &$flight): void {
                $hobbs += $this->centsFromAmount((string) $aircraft->current_hobbs_hours);
                $flight += $this->centsFromAmount((string) $aircraft->current_flight_hours);
            });

        return 'H '.$this->formatCents($hobbs).' / F '.$this->formatCents($flight);
    }

    private function centsFromAmount(string $amount): int
    {
        if (preg_match('/^\d+(\.\d{1,2})?$/', $amount) !== 1) {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function formatCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0');
    }
}
