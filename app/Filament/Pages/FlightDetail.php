<?php

namespace App\Filament\Pages;

use App\Actions\Checklists\BlockFlightChecklistItem;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\StartFlightChecklist;
use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Enums\Access\PermissionName;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightChecklistItem;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;

class FlightDetail extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $slug = 'flights/{record}';

    protected string $view = 'filament.pages.flight-detail';

    public Flight $flight;

    public function mount(int|string $record): void
    {
        $this->flight = Flight::query()
            ->with($this->flightRelations())
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->flight), 403);
    }

    public function startChecklist(int $checklistId): void
    {
        app(StartFlightChecklist::class)->handle($this->actor(), $this->flightChecklist($checklistId));

        $this->reloadFlight();
    }

    public function completeChecklistItem(int $itemId): void
    {
        app(CompleteFlightChecklistItem::class)->handle($this->actor(), $this->flightChecklistItem($itemId));

        $this->reloadFlight();
    }

    public function blockChecklistItem(int $itemId): void
    {
        app(BlockFlightChecklistItem::class)->handle(
            $this->actor(),
            $this->flightChecklistItem($itemId),
            'Bloqueado desde detalle de vuelo.',
        );

        $this->reloadFlight();
    }

    public function closeOperationally(): void
    {
        app(OperationallyCloseFlight::class)->handle(
            $this->actor(),
            $this->flight,
            'Cierre operacional desde detalle de vuelo.',
        );

        $this->reloadFlight();
    }

    public function closeAdministratively(): void
    {
        app(AdministrativelyCloseFlight::class)->handle(
            $this->actor(),
            $this->flight,
            'Cierre administrativo desde detalle de vuelo.',
        );

        $this->reloadFlight();
    }

    public function canExecuteChecklist(FlightChecklist $checklist): bool
    {
        return auth()->user()?->can('execute', $checklist) ?? false;
    }

    public function completedItemsCount(FlightChecklist $checklist): int
    {
        return $checklist->items
            ->filter(fn (FlightChecklistItem $item): bool => $item->status === ChecklistStatus::Completed)
            ->count();
    }

    public function checklistStatusClass(ChecklistStatus $status): string
    {
        return match ($status) {
            ChecklistStatus::Completed => 'border-emerald-500/50 bg-emerald-500/10 text-emerald-200',
            ChecklistStatus::Blocked => 'border-red-500/50 bg-red-500/10 text-red-200',
            ChecklistStatus::InProgress => 'border-cyan-500/50 bg-cyan-500/10 text-cyan-200',
            ChecklistStatus::Pending => 'border-slate-600 bg-slate-800 text-slate-200',
        };
    }

    public function checklistCanReceiveActions(FlightChecklist $checklist): bool
    {
        return $this->canExecuteChecklist($checklist)
            && ! in_array($checklist->status, [ChecklistStatus::Completed, ChecklistStatus::Blocked], true);
    }

    public function canCloseOperationally(): bool
    {
        return $this->flight->status === FlightStatus::Completed
            && (auth()->user()?->can('operationallyClose', $this->flight) ?? false);
    }

    public function canCloseAdministratively(): bool
    {
        return $this->flight->status === FlightStatus::OperationallyClosed
            && (auth()->user()?->can('administrativelyClose', $this->flight) ?? false);
    }

    public function calculatedParametersReady(): bool
    {
        return $this->flight->parameters !== null
            && $this->flight->parameters->hobbs_minutes !== null
            && $this->flight->parameters->flight_minutes !== null
            && $this->flight->parameters->fuel_consumed !== null;
    }

    public function completedChecklistsCount(): int
    {
        return $this->flight->checklists
            ->filter(fn (FlightChecklist $checklist): bool => $checklist->status === ChecklistStatus::Completed)
            ->count();
    }

    public function blockedChecklistsCount(): int
    {
        return $this->flight->checklists
            ->filter(fn (FlightChecklist $checklist): bool => $checklist->status === ChecklistStatus::Blocked)
            ->count();
    }

    public function flightStatusClass(FlightStatus $status): string
    {
        return match ($status) {
            FlightStatus::AdministrativelyClosed => 'border-emerald-500/50 bg-emerald-500/10 text-emerald-200',
            FlightStatus::OperationallyClosed => 'border-cyan-500/50 bg-cyan-500/10 text-cyan-200',
            FlightStatus::Completed => 'border-amber-500/50 bg-amber-500/10 text-amber-200',
            FlightStatus::Cancelled => 'border-red-500/50 bg-red-500/10 text-red-200',
            default => 'border-slate-600 bg-slate-800 text-slate-200',
        };
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewFlights->value;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function getTitle(): string
    {
        return 'Vuelo '.$this->flight->id;
    }

    /**
     * @return array<int|string, string|\Closure>
     */
    private function flightRelations(): array
    {
        return [
            'quote',
            'customer',
            'student',
            'aircraft',
            'route',
            'flightType',
            'pilot',
            'instructor',
            'parameters',
            'checklists' => fn ($query) => $query->orderBy('id'),
            'checklists.items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'statusHistory',
        ];
    }

    private function reloadFlight(): void
    {
        $this->flight = Flight::query()
            ->with($this->flightRelations())
            ->findOrFail($this->flight->id);
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function flightChecklist(int $checklistId): FlightChecklist
    {
        return $this->flight->checklists()
            ->whereKey($checklistId)
            ->firstOrFail();
    }

    private function flightChecklistItem(int $itemId): FlightChecklistItem
    {
        return FlightChecklistItem::query()
            ->whereKey($itemId)
            ->whereHas('flightChecklist', fn (Builder $query) => $query->where('flight_id', $this->flight->id))
            ->firstOrFail();
    }
}
