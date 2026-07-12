<?php

namespace App\Filament\Pages;

use App\Actions\Alerts\AcknowledgeAlert;
use App\Actions\Alerts\ReopenAlert;
use App\Actions\Alerts\ResolveAlert;
use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Alert;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class AlertsHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Alertas';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 60;

    protected string $view = 'filament.pages.alerts-hub';

    public string $search = '';

    public string $severityFilter = 'all';

    public string $statusFilter = 'open';

    public string $sourceFilter = 'all';

    public string $dateFilter = 'all';

    public ?int $selectedAlertId = null;

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewAlerts->value;
    }

    public function getTitle(): string
    {
        return 'Alertas';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Abiertas', 'value' => Alert::where('status', AlertStatus::Open->value)->count()],
            ['label' => 'Criticas', 'value' => Alert::where('severity', AlertSeverity::Critical->value)->count()],
            ['label' => 'Reconocidas', 'value' => Alert::where('status', AlertStatus::Acknowledged->value)->count()],
            ['label' => 'Resueltas', 'value' => Alert::where('status', AlertStatus::Resolved->value)->count()],
        ];
    }

    /**
     * @return Collection<int, Alert>
     */
    public function alerts(): Collection
    {
        return Alert::query()
            ->with(['flight', 'aircraft'])
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('message', 'like', '%'.$this->search.'%')
                        ->orWhere('source', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->severityFilter !== 'all', fn ($query) => $query->where('severity', $this->severityFilter))
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->sourceFilter !== 'all', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('type', $this->sourceFilter)
                        ->orWhere('source', 'like', $this->sourceFilter.'%');
                });
            })
            ->when($this->dateFilter === 'today', fn ($query) => $query->whereDate('created_at', now(config('app.timezone'))->toDateString()))
            ->when($this->dateFilter === 'week', fn ($query) => $query->where('created_at', '>=', now(config('app.timezone'))->subDays(7)))
            ->orderByRaw("case severity when 'critical' then 0 when 'high' then 1 when 'warning' then 1 when 'medium' then 2 else 3 end")
            ->latest()
            ->limit(30)
            ->get();
    }

    public function selectedAlert(): ?Alert
    {
        if ($this->selectedAlertId === null) {
            return null;
        }

        return Alert::query()
            ->with(['flight.aircraft', 'aircraft', 'flightChecklist.flight', 'acknowledgedByUser', 'resolvedByUser'])
            ->find($this->selectedAlertId);
    }

    public function selectAlert(int $alertId): void
    {
        $this->selectedAlertId = $alertId;
    }

    public function acknowledge(int $alertId, AcknowledgeAlert $acknowledgeAlert): void
    {
        $acknowledgeAlert->handle(Alert::query()->findOrFail($alertId), $this->actor());
        $this->selectedAlertId = $alertId;

        Notification::make()
            ->title('Alerta reconocida.')
            ->success()
            ->send();
    }

    public function resolve(int $alertId, ResolveAlert $resolveAlert): void
    {
        $resolveAlert->handle(Alert::query()->findOrFail($alertId), $this->actor(), 'Resuelta desde panel de alertas.');
        $this->selectedAlertId = $alertId;

        Notification::make()
            ->title('Alerta marcada como resuelta.')
            ->success()
            ->send();
    }

    public function reopen(int $alertId, ReopenAlert $reopenAlert): void
    {
        $reopenAlert->handle(Alert::query()->findOrFail($alertId));
        $this->selectedAlertId = $alertId;

        Notification::make()
            ->title('Alerta reabierta.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function sourceOptions(): array
    {
        return [
            ['value' => AlertSource::FuelConsumption->value, 'label' => 'Combustible'],
            ['value' => AlertSource::MaintenanceEvent->value, 'label' => 'Mantenimiento'],
            ['value' => AlertSource::ChecklistTemplateMissing->value, 'label' => 'Checklist faltante'],
            ['value' => AlertSource::CriticalChecklistPending->value, 'label' => 'Checklist critico'],
            ['value' => AlertSource::PilotMissing->value, 'label' => 'Piloto'],
            ['value' => AlertSource::InstructorMissing->value, 'label' => 'Instructor'],
            ['value' => AlertSource::AircraftBlocked->value, 'label' => 'Aeronave'],
            ['value' => AlertSource::AdministrativeClosurePending->value, 'label' => 'Cierre administrativo'],
        ];
    }

    public function relatedUrl(Alert $alert): ?string
    {
        if ($alert->flight_id !== null) {
            return FlightDetail::getUrl(['record' => $alert->flight_id], panel: 'admin', isAbsolute: false);
        }

        if ($alert->flightChecklist?->flight_id !== null) {
            return FlightDetail::getUrl(['record' => $alert->flightChecklist->flight_id], panel: 'admin', isAbsolute: false);
        }

        return null;
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
