<?php

namespace App\Filament\Pages;

use App\Actions\Checklists\BlockFlightChecklistItem;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\StartFlightChecklist;
use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\ManageConvertedFlight;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\PermissionName;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightChecklistItem;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Flights\FlightData;
use App\ValueObjects\Flights\FlightParameterData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;

class FlightDetail extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $slug = 'flights/{record}';

    protected string $view = 'filament.pages.flight-detail';

    public Flight $flight;

    public string $actualDepartureAt = '';

    public string $actualArrivalAt = '';

    public ?string $hobbsStart = null;

    public ?string $hobbsEnd = null;

    public ?string $flightStart = null;

    public ?string $flightEnd = null;

    public ?string $fuelBefore = null;

    public ?string $fuelAfter = null;

    public ?string $parameterNotes = null;

    public string $manageScheduledDepartureAt = '';

    public string $manageScheduledArrivalAt = '';

    public ?int $managePilotId = null;

    public ?int $manageInstructorId = null;

    public int $managePassengerCount = 0;

    public ?string $manageDispatchNotes = null;

    public function mount(int|string $record): void
    {
        $this->flight = Flight::query()
            ->with($this->flightRelations())
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->flight), 403);

        $this->syncParameterForm();
        $this->syncManagementForm();
    }

    public function manageFlight(): void
    {
        $validated = $this->validate([
            'manageScheduledDepartureAt' => ['required', 'date'],
            'manageScheduledArrivalAt' => ['nullable', 'date', 'after_or_equal:manageScheduledDepartureAt'],
            'managePilotId' => ['nullable', 'integer', 'exists:pilots,id'],
            'manageInstructorId' => ['nullable', 'integer', 'exists:pilots,id', 'different:managePilotId'],
            'managePassengerCount' => ['required', 'integer', 'min:0', 'max:20'],
            'manageDispatchNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        app(ManageConvertedFlight::class)->handle($this->actor(), $this->flight, new FlightData(
            customerId: $this->flight->customer_id,
            aircraftId: $this->flight->aircraft_id,
            flightTypeId: $this->flight->flight_type_id,
            scheduledDepartureAt: CarbonImmutable::parse($validated['manageScheduledDepartureAt'], 'America/Guayaquil'),
            scheduledArrivalAt: filled($validated['manageScheduledArrivalAt'] ?? null)
                ? CarbonImmutable::parse($validated['manageScheduledArrivalAt'], 'America/Guayaquil')
                : null,
            quoteId: $this->flight->quote_id,
            studentId: $this->flight->student_id,
            routeId: $this->flight->route_id,
            pilotId: $validated['managePilotId'] ?? null,
            instructorId: $validated['manageInstructorId'] ?? null,
            passengerCount: $validated['managePassengerCount'],
            dispatchNotes: $validated['manageDispatchNotes'] ?? null,
        ));

        $this->reloadFlight();
    }

    public function recordParameters(): void
    {
        $validated = $this->validate([
            'actualDepartureAt' => ['required', 'date'],
            'actualArrivalAt' => ['required', 'date', 'after_or_equal:actualDepartureAt'],
            'hobbsStart' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'hobbsEnd' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'flightStart' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'flightEnd' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'fuelBefore' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'fuelAfter' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'parameterNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        app(RecordFlightParameters::class)->handle($this->actor(), $this->flight, new FlightParameterData(
            actualDepartureAt: CarbonImmutable::parse($validated['actualDepartureAt'], 'America/Guayaquil'),
            actualArrivalAt: CarbonImmutable::parse($validated['actualArrivalAt'], 'America/Guayaquil'),
            hobbsStart: $validated['hobbsStart'],
            hobbsEnd: $validated['hobbsEnd'],
            flightStart: $validated['flightStart'],
            flightEnd: $validated['flightEnd'],
            fuelBefore: $validated['fuelBefore'],
            fuelAfter: $validated['fuelAfter'],
            notes: $validated['parameterNotes'] ?? null,
        ));

        app(CalculateFlightParameters::class)->handle($this->actor(), $this->flight->refresh());

        $this->reloadFlight();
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

    public function canRecordParameters(): bool
    {
        return auth()->user()?->can('recordParameters', $this->flight) ?? false;
    }

    public function canManageFlightAssignment(): bool
    {
        return auth()->user()?->can('update', $this->flight) ?? false;
    }

    public function pilotOptions()
    {
        return Pilot::query()->where('is_active', true)->orderBy('name')->get();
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

        $this->syncParameterForm();
        $this->syncManagementForm();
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

    private function syncParameterForm(): void
    {
        $timezone = 'America/Guayaquil';
        $parameters = $this->flight->parameters;

        $this->actualDepartureAt = ($this->flight->actual_departure_at ?? $this->flight->scheduled_departure_at)
            ?->timezone($timezone)
            ->format('Y-m-d\TH:i') ?? '';
        $this->actualArrivalAt = ($this->flight->actual_arrival_at ?? $this->flight->scheduled_arrival_at)
            ?->timezone($timezone)
            ->format('Y-m-d\TH:i') ?? '';
        $this->hobbsStart = $parameters?->hobbs_start;
        $this->hobbsEnd = $parameters?->hobbs_end;
        $this->flightStart = $parameters?->flight_start;
        $this->flightEnd = $parameters?->flight_end;
        $this->fuelBefore = $parameters?->fuel_before;
        $this->fuelAfter = $parameters?->fuel_after;
        $this->parameterNotes = $parameters?->notes;
    }

    private function syncManagementForm(): void
    {
        $timezone = 'America/Guayaquil';

        $this->manageScheduledDepartureAt = $this->flight->scheduled_departure_at
            ?->timezone($timezone)
            ->format('Y-m-d\TH:i') ?? '';
        $this->manageScheduledArrivalAt = $this->flight->scheduled_arrival_at
            ?->timezone($timezone)
            ->format('Y-m-d\TH:i') ?? '';
        $this->managePilotId = $this->flight->pilot_id;
        $this->manageInstructorId = $this->flight->instructor_id;
        $this->managePassengerCount = $this->flight->passenger_count;
        $this->manageDispatchNotes = $this->flight->dispatch_notes;
    }
}
