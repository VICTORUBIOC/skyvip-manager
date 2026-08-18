<?php

namespace App\Filament\Pages;

use App\Actions\Checklists\BlockFlightChecklistItem;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Checklists\StartFlightChecklist;
use App\Actions\Finance\SaveFlightOperationalExpense;
use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\CancelFlight;
use App\Actions\Flights\ChangeFlightStatus;
use App\Actions\Flights\ManageConvertedFlight;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Flights\RescheduleFlight;
use App\Actions\Flights\SaveFlightWaitingTime;
use App\Actions\Fuel\DeleteFuelMovement;
use App\Actions\Fuel\SaveFuelMovement;
use App\Enums\Access\PermissionName;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Exceptions\FlightConflictException;
use App\Filament\Pages\Concerns\NotifiesFlightConflicts;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightChecklistItem;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\Pilot;
use App\Models\User;
use App\Services\Finance\FlightCostingService;
use App\Services\Scheduling\FlightDateTimeConverter;
use App\Services\Scheduling\FlightTransitionRequirements;
use App\ValueObjects\Flights\FlightData;
use App\ValueObjects\Flights\FlightParameterData;
use App\ValueObjects\Fuel\FuelMovementData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FlightDetail extends Page
{
    use NotifiesFlightConflicts;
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

    public bool $noIncidentsDeclared = false;

    public string $manageScheduledDepartureAt = '';

    public string $manageScheduledArrivalAt = '';

    public ?int $managePilotId = null;

    public ?int $manageInstructorId = null;

    public int $managePassengerCount = 0;

    public ?string $manageDispatchNotes = null;

    public string $rescheduleScheduledDepartureAt = '';

    public string $rescheduleScheduledArrivalAt = '';

    public ?int $supplyId = null;

    public ?int $supplyLocationId = null;

    public string $supplyMovementDate = '';

    public string $supplyGallons = '0';

    public string $supplyUnitCost = '0';

    public ?string $supplyNotes = null;

    public ?int $refillId = null;

    public ?int $refillLocationId = null;

    public string $refillOccurredAt = '';

    public string $refillGallons = '0';

    public string $refillUnitCost = '0';

    public ?string $refillReferenceNumber = null;

    public ?string $refillNotes = null;

    public string $waitingStartedAt = '';

    public string $waitingEndedAt = '';

    public ?string $waitingNotes = null;

    public ?int $expenseAirportId = null;

    public string $expenseCategory = 'per_diem';

    public string $expenseDescription = '';

    public string $expenseDate = '';

    public string $expenseQuantity = '1.00';

    public string $expenseUnitAmount = '0.0000';

    public bool $expenseBillable = false;

    public bool $expenseInternal = true;

    public bool $expenseIncluded = false;

    public bool $expenseTaxable = false;

    public ?string $expenseReference = null;

    public ?string $expenseNotes = null;

    public function mount(int|string $record): void
    {
        $this->flight = Flight::query()
            ->with($this->flightRelations())
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->flight), 403);

        $this->syncParameterForm();
        $this->syncManagementForm();
        $this->resetSupplyForm();
        $this->resetRefillForm();
        $this->resetCostForms();
    }

    public function manageFlight(): void
    {
        $validated = $this->validate([
            'manageScheduledDepartureAt' => ['required', 'date'],
            'manageScheduledArrivalAt' => ['nullable', 'date', 'after_or_equal:manageScheduledDepartureAt'],
            'managePilotId' => ['nullable', 'integer', 'exists:pilots,id'],
            'manageInstructorId' => ['nullable', 'integer', 'exists:pilots,id', 'different:managePilotId'],
            'manageDispatchNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $dates = app(FlightDateTimeConverter::class);

        try {
            app(ManageConvertedFlight::class)->handle($this->actor(), $this->flight, new FlightData(
                customerId: $this->flight->customer_id,
                aircraftId: $this->flight->aircraft_id,
                flightTypeId: $this->flight->flight_type_id,
                scheduledDepartureAt: $dates->localInputToUtc($validated['manageScheduledDepartureAt']),
                scheduledArrivalAt: filled($validated['manageScheduledArrivalAt'] ?? null)
                    ? $dates->localInputToUtc($validated['manageScheduledArrivalAt'])
                    : null,
                quoteId: $this->flight->quote_id,
                studentId: $this->flight->student_id,
                routeId: $this->flight->route_id,
                pilotId: $validated['managePilotId'] ?? null,
                instructorId: $validated['manageInstructorId'] ?? null,
                passengerCount: $this->flight->passenger_count,
                dispatchNotes: $validated['manageDispatchNotes'] ?? null,
            ));
        } catch (FlightConflictException $exception) {
            $this->notifyFlightConflict($exception);

            return;
        }

        $this->reloadFlight();
    }

    public function rescheduleFlight(): void
    {
        $validated = $this->validate([
            'rescheduleScheduledDepartureAt' => ['required', 'date'],
            'rescheduleScheduledArrivalAt' => ['nullable', 'date', 'after_or_equal:rescheduleScheduledDepartureAt'],
        ]);

        $dates = app(FlightDateTimeConverter::class);

        try {
            app(RescheduleFlight::class)->handle(
                actor: $this->actor(),
                flight: $this->flight,
                scheduledDepartureAt: $dates->localInputToUtc($validated['rescheduleScheduledDepartureAt']),
                scheduledArrivalAt: filled($validated['rescheduleScheduledArrivalAt'] ?? null)
                    ? $dates->localInputToUtc($validated['rescheduleScheduledArrivalAt'])
                    : null,
            );
        } catch (FlightConflictException $exception) {
            $this->notifyFlightConflict($exception);

            return;
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo reprogramar el vuelo.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->reloadFlight();
        Notification::make()->title('Vuelo reprogramado.')->success()->send();
    }

    public function cancelFlight(): void
    {
        try {
            app(CancelFlight::class)->handle(
                actor: $this->actor(),
                flight: $this->flight,
                notes: 'Cancelado antes de la gestión inicial desde detalle de vuelo.',
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo cancelar el vuelo.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->reloadFlight();
        Notification::make()->title('Vuelo cancelado.')->success()->send();
    }

    public function recordParameters(): void
    {
        $rules = [
            'parameterNotes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->showInitialParameterFields()) {
            $rules = [
                ...$rules,
                'actualDepartureAt' => ['required', 'date'],
                'hobbsStart' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
                'flightStart' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
                'fuelBefore' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            ];
        }

        if ($this->showFinalParameterFields()) {
            $rules = [
                ...$rules,
                'actualDepartureAt' => ['nullable', 'date'],
                'actualArrivalAt' => ['required', 'date'],
                'hobbsEnd' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
                'flightEnd' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
                'fuelAfter' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            ];
        }

        if (! $this->showInitialParameterFields() && ! $this->showFinalParameterFields()) {
            Notification::make()
                ->title('Parámetros no requeridos en esta fase.')
                ->body('Avanza el flujo del vuelo para habilitar el bloque que corresponde.')
                ->warning()
                ->send();

            return;
        }

        $validated = $this->validate($rules);
        $parameters = $this->flight->parameters;

        try {
            $updated = app(RecordFlightParameters::class)->handle($this->actor(), $this->flight, new FlightParameterData(
                actualDepartureAt: $this->showInitialParameterFields() ? CarbonImmutable::parse($validated['actualDepartureAt'], 'America/Guayaquil') : $this->flight->actual_departure_at,
                actualArrivalAt: $this->showFinalParameterFields() ? CarbonImmutable::parse($validated['actualArrivalAt'], 'America/Guayaquil') : $this->flight->actual_arrival_at,
                hobbsStart: $this->showInitialParameterFields() ? $validated['hobbsStart'] : $parameters?->hobbs_start,
                hobbsEnd: $this->showFinalParameterFields() ? $validated['hobbsEnd'] : $parameters?->hobbs_end,
                flightStart: $this->showInitialParameterFields() ? $validated['flightStart'] : $parameters?->flight_start,
                flightEnd: $this->showFinalParameterFields() ? $validated['flightEnd'] : $parameters?->flight_end,
                fuelBefore: $this->showInitialParameterFields() ? $validated['fuelBefore'] : $parameters?->fuel_before,
                fuelAfter: $this->showFinalParameterFields() ? $validated['fuelAfter'] : $parameters?->fuel_after,
                notes: $this->showFinalParameterFields() ? ($validated['parameterNotes'] ?? null) : $parameters?->notes,
                noIncidentsDeclared: $this->showFinalParameterFields() ? $this->noIncidentsDeclared : (bool) $parameters?->no_incidents_declared,
            ));
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudieron guardar los parámetros.')->body($exception->getMessage())->danger()->send();

            return;
        }

        try {
            if ($this->parameterDatasetComplete($updated->refresh())) {
                app(CalculateFlightParameters::class)->handle($this->actor(), $updated);
            }
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo calcular el consumo.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->reloadFlight();
    }

    public function startChecklist(int $checklistId): void
    {
        app(StartFlightChecklist::class)->handle($this->actor(), $this->flightChecklist($checklistId));

        $this->reloadFlight();
    }

    public function saveWaitingTime(): void
    {
        $data = $this->validate(['waitingStartedAt' => ['required', 'date'], 'waitingEndedAt' => ['required', 'date'], 'waitingNotes' => ['nullable', 'string', 'max:1000']]);
        try {
            app(SaveFlightWaitingTime::class)->handle($this->actor(), $this->flight, CarbonImmutable::parse($data['waitingStartedAt'], 'America/Guayaquil'), CarbonImmutable::parse($data['waitingEndedAt'], 'America/Guayaquil'), $data['waitingNotes'] ?? null);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo registrar la espera.')->body($exception->getMessage())->danger()->send();

            return;
        }
        $this->reloadFlight();
        Notification::make()->title('Espera registrada por tramo.')->success()->send();
    }

    public function saveOperationalExpense(): void
    {
        $data = $this->validate(['expenseAirportId' => ['nullable', 'integer', 'exists:airports,id'], 'expenseCategory' => ['required', 'in:per_diem,miscellaneous,airport_fee,waiting,other'], 'expenseDescription' => ['required', 'string', 'max:255'], 'expenseDate' => ['required', 'date_format:Y-m-d'], 'expenseQuantity' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'expenseUnitAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'], 'expenseReference' => ['nullable', 'string', 'max:128'], 'expenseNotes' => ['nullable', 'string', 'max:1000']]);
        try {
            app(SaveFlightOperationalExpense::class)->handle($this->actor(), $this->flight, ['airport_id' => $data['expenseAirportId'] ?? null, 'category' => $data['expenseCategory'], 'description' => $data['expenseDescription'], 'expense_date' => $data['expenseDate'], 'quantity' => $data['expenseQuantity'], 'unit_amount' => $data['expenseUnitAmount'], 'is_billable' => $this->expenseBillable, 'is_internal_cost' => $this->expenseInternal, 'is_included' => $this->expenseIncluded, 'is_taxable' => $this->expenseTaxable, 'reference_number' => $data['expenseReference'] ?? null, 'notes' => $data['expenseNotes'] ?? null]);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo registrar el gasto.')->body($exception->getMessage())->danger()->send();

            return;
        }
        $this->reloadFlight();
        Notification::make()->title('Gasto operativo registrado.')->success()->send();
    }

    public function airports(): Collection
    {
        return Airport::query()->orderBy('name')->get();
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

    public function generateChecklist(): void
    {
        abort_unless($this->actor()->can(PermissionName::UpdateFlights->value), 403);

        if ($this->flight->checklists()->exists()) {
            Notification::make()
                ->title('El vuelo ya tiene checklist generado.')
                ->warning()
                ->send();

            return;
        }

        $checklist = app(GenerateFlightChecklist::class)->handle($this->flight);

        $notification = Notification::make()
            ->title($checklist instanceof FlightChecklist ? 'Checklist generado.' : 'No existe plantilla compatible.')
            ->body($checklist instanceof FlightChecklist ? null : 'Se registro una alerta operacional para seguimiento.');

        $checklist instanceof FlightChecklist
            ? $notification->success()
            : $notification->warning();

        $notification->send();

        $this->reloadFlight();
    }

    public function closeOperationally(): void
    {
        try {
            app(OperationallyCloseFlight::class)->handle(
                $this->actor(),
                $this->flight,
                'Cierre operacional desde detalle de vuelo.',
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se puede cerrar operacionalmente.')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->reloadFlight();
    }

    public function saveFuelSupply(): void
    {
        $validated = $this->validate([
            'supplyLocationId' => ['required', 'integer', 'exists:fuel_locations,id'],
            'supplyMovementDate' => ['required', 'date_format:Y-m-d'],
            'supplyGallons' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'supplyUnitCost' => ['required', 'regex:/^\d{1,6}(\.\d{1,4})?$/'],
            'supplyNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $movement = $this->supplyId === null ? null : $this->flight->fuelSupplies()->findOrFail($this->supplyId);

            app(SaveFuelMovement::class)->handle($this->actor(), new FuelMovementData(
                fuelLocationId: $validated['supplyLocationId'],
                type: FuelMovementType::Supply,
                quantity: $validated['supplyGallons'],
                occurredAt: CarbonImmutable::parse($validated['supplyMovementDate'], 'America/Guayaquil'),
                aircraftId: $this->flight->aircraft_id,
                flightId: $this->flight->id,
                unitCost: $validated['supplyUnitCost'],
                notes: $validated['supplyNotes'] ?? null,
                movementDate: $validated['supplyMovementDate'],
            ), $movement);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo guardar el abastecimiento.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->resetSupplyForm();
        $this->reloadFlight();
    }

    public function editFuelSupply(int $movementId): void
    {
        abort_unless($this->actor()->can('update', $this->flight->fuelSupplies()->findOrFail($movementId)), 403);

        $movement = $this->flight->fuelSupplies()->findOrFail($movementId);
        $this->supplyId = $movement->id;
        $this->supplyLocationId = $movement->fuel_location_id;
        $this->supplyMovementDate = $movement->movement_date?->format('Y-m-d') ?? $movement->occurred_at->format('Y-m-d');
        $this->supplyGallons = $movement->quantity;
        $this->supplyUnitCost = $movement->unit_cost ?? '0';
        $this->supplyNotes = $movement->notes;
    }

    public function saveInFlightRefill(): void
    {
        $validated = $this->validate([
            'refillLocationId' => ['required', 'integer', 'exists:fuel_locations,id'],
            'refillOccurredAt' => ['required', 'date'],
            'refillGallons' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'refillUnitCost' => ['required', 'regex:/^\d{1,6}(\.\d{1,4})?$/'],
            'refillReferenceNumber' => ['nullable', 'string', 'max:128'],
            'refillNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $movement = $this->refillId === null ? null : $this->flight->inFlightRefills()->findOrFail($this->refillId);
            app(SaveFuelMovement::class)->handle($this->actor(), new FuelMovementData(
                fuelLocationId: $validated['refillLocationId'], type: FuelMovementType::InFlightRefill,
                quantity: $validated['refillGallons'], occurredAt: CarbonImmutable::parse($validated['refillOccurredAt'], 'America/Guayaquil'),
                aircraftId: $this->flight->aircraft_id, flightId: $this->flight->id, unitCost: $validated['refillUnitCost'],
                notes: $validated['refillNotes'] ?? null, referenceNumber: $validated['refillReferenceNumber'] ?? null,
            ), $movement);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo guardar el refill.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->resetRefillForm();
        $this->resetCostForms();
        $this->reloadFlight();
    }

    public function editInFlightRefill(int $movementId): void
    {
        $movement = $this->flight->inFlightRefills()->findOrFail($movementId);
        abort_unless($this->actor()->can('update', $movement), 403);
        $this->refillId = $movement->id;
        $this->refillLocationId = $movement->fuel_location_id;
        $this->refillOccurredAt = $movement->occurred_at->timezone('America/Guayaquil')->format('Y-m-d\TH:i');
        $this->refillGallons = $movement->quantity;
        $this->refillUnitCost = $movement->unit_cost ?? '0';
        $this->refillReferenceNumber = $movement->reference_number;
        $this->refillNotes = $movement->notes;
    }

    public function deleteInFlightRefill(int $movementId): void
    {
        app(DeleteFuelMovement::class)->handle($this->actor(), $this->flight->inFlightRefills()->findOrFail($movementId));
        $this->reloadFlight();
    }

    public function fuelLocationOptions()
    {
        return FuelLocation::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function canRecordFuelSupply(): bool
    {
        return auth()->user()?->can('create', FuelMovement::class) ?? false;
    }

    public function closeAdministratively(): void
    {
        try {
            app(AdministrativelyCloseFlight::class)->handle(
                $this->actor(),
                $this->flight,
                'Cierre administrativo desde detalle de vuelo.',
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se puede cerrar administrativamente.')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->reloadFlight();
    }

    public function advanceFlight(): void
    {
        $nextStatus = $this->nextFlightStatus();

        if (! $nextStatus instanceof FlightStatus) {
            return;
        }

        if ($this->flight->status === FlightStatus::PendingAssignment) {
            $this->manageFlight();

            return;
        }

        if ($this->flight->status === FlightStatus::PostFlight) {
            $this->closeOperationally();

            return;
        }

        if ($this->flight->status === FlightStatus::OperationallyClosed) {
            $this->closeAdministratively();

            return;
        }

        try {
            app(ChangeFlightStatus::class)->handle(
                actor: $this->actor(),
                flight: $this->flight,
                toStatus: $nextStatus,
                notes: 'Avance de etapa desde detalle de vuelo.',
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se puede avanzar el vuelo.')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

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
            ChecklistStatus::Completed => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            ChecklistStatus::Blocked => 'border-red-200 bg-red-50 text-red-700',
            ChecklistStatus::InProgress => 'border-cyan-200 bg-cyan-50 text-cyan-700',
            ChecklistStatus::Pending => 'border-slate-200 bg-white text-slate-700',
        };
    }

    public function checklistCanReceiveActions(FlightChecklist $checklist): bool
    {
        return $this->canExecuteChecklist($checklist)
            && ! in_array($checklist->status, [ChecklistStatus::Completed, ChecklistStatus::Blocked], true);
    }

    public function canCloseOperationally(): bool
    {
        return $this->flight->status === FlightStatus::PostFlight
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
        return $this->flight->status === FlightStatus::PendingAssignment
            && (auth()->user()?->can('update', $this->flight) ?? false);
    }

    public function canRescheduleFlight(): bool
    {
        return in_array($this->flight->status, [FlightStatus::Scheduled, FlightStatus::Rescheduled], true)
            && (auth()->user()?->can('update', $this->flight) ?? false);
    }

    public function canCancelFlight(): bool
    {
        return $this->flight->status === FlightStatus::PendingAssignment
            && (auth()->user()?->can('changeStatus', $this->flight) ?? false);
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
            FlightStatus::Closed => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            FlightStatus::OperationallyClosed => 'border-cyan-200 bg-cyan-50 text-cyan-700',
            FlightStatus::PostFlight, FlightStatus::Landed => 'border-amber-200 bg-amber-50 text-amber-700',
            FlightStatus::InFlight => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            FlightStatus::Cancelled => 'border-red-200 bg-red-50 text-red-700',
            default => 'border-slate-200 bg-white text-slate-700',
        };
    }

    /**
     * @return list<array{status: FlightStatus, label: string, state: string}>
     */
    public function workflowSteps(): array
    {
        $workflow = app(FlightTransitionRequirements::class)->workflow();
        $currentIndex = array_search($this->flight->status, $workflow, true);

        return collect($workflow)
            ->map(function (FlightStatus $status, int $index) use ($currentIndex): array {
                $state = match (true) {
                    $currentIndex === false => 'pending',
                    $index < $currentIndex => 'complete',
                    $index === $currentIndex => 'current',
                    default => 'pending',
                };

                return [
                    'status' => $status,
                    'label' => $status->label(),
                    'state' => $state,
                ];
            })
            ->all();
    }

    /**
     * @return array{complete: list<string>, pending: list<string>, blocking: list<string>, next: ?FlightStatus}
     */
    public function transitionSummary(): array
    {
        $summary = app(FlightTransitionRequirements::class)->summarize($this->flight);

        if ($summary['next'] instanceof FlightStatus && ! $this->canRunPrimaryAction()) {
            $summary['blocking'][] = 'Tu usuario no tiene permiso para ejecutar esta etapa.';
        }

        return $summary;
    }

    public function nextFlightStatus(): ?FlightStatus
    {
        return app(FlightTransitionRequirements::class)->nextStatus($this->flight->status);
    }

    public function primaryActionLabel(): ?string
    {
        return app(FlightTransitionRequirements::class)->actionLabel($this->flight->status);
    }

    public function formatFlightDateTime(string $attribute, string $format, string $fallback): string
    {
        return app(FlightDateTimeConverter::class)
            ->formatRawUtcAttribute($this->flight, $attribute, $format, $fallback);
    }

    public function parameterFormTitle(): string
    {
        return match ($this->parameterFormMode()) {
            'initial' => 'Registrar salida e iniciales',
            'final' => 'Registrar aterrizaje y finales',
            default => 'Registrar Parámetros',
        };
    }

    public function parameterFormDescription(): string
    {
        return match ($this->parameterFormMode()) {
            'initial' => 'Completa solo los datos necesarios para iniciar el vuelo.',
            'final' => 'Completa los datos de llegada, lecturas finales, combustible y novedades.',
            default => 'El registro se habilita cuando el flujo llegue a la fase correspondiente.',
        };
    }

    public function parameterSubmitLabel(): string
    {
        return match ($this->parameterFormMode()) {
            'initial' => 'Guardar salida e iniciales',
            'final' => 'Guardar aterrizaje y finales',
            default => 'Registrar Parámetros',
        };
    }

    public function showInitialParameterFields(): bool
    {
        return $this->parameterFormMode() === 'initial';
    }

    public function showFinalParameterFields(): bool
    {
        return $this->parameterFormMode() === 'final';
    }

    public function parameterFieldClass(): string
    {
        return 'w-full rounded-lg border-cyan-300 bg-cyan-50/70 text-sm shadow-sm ring-1 ring-cyan-100 focus:border-cyan-500 focus:ring-cyan-500';
    }

    /**
     * @param  list<string>  $messages
     * @return list<array{message: string, label: string, href: string}>
     */
    public function actionableRequirements(array $messages): array
    {
        return collect($messages)
            ->map(fn (string $message): array => [
                'message' => $message,
                ...$this->requirementAction($message),
            ])
            ->all();
    }

    public function primaryActionReady(): bool
    {
        $summary = $this->transitionSummary();

        return $summary['next'] instanceof FlightStatus
            && $summary['pending'] === []
            && $summary['blocking'] === [];
    }

    public function canRunPrimaryAction(): bool
    {
        return match ($this->flight->status) {
            FlightStatus::PendingAssignment => $this->canManageFlightAssignment(),
            FlightStatus::PostFlight => $this->canCloseOperationally(),
            FlightStatus::OperationallyClosed => $this->canCloseAdministratively(),
            default => auth()->user()?->can('changeStatus', $this->flight) ?? false,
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

    /** @return array<string, string|bool|null> */
    public function costSheet(): array
    {
        abort_unless($this->actor()->can(PermissionName::ViewInternalCosts->value), 403);

        return app(FlightCostingService::class)->summary($this->flight);
    }

    /**
     * @return array<int|string, string|\Closure>
     */
    private function flightRelations(): array
    {
        return [
            'quote.associatedCosts',
            'customer',
            'student',
            'aircraft',
            'route',
            'flightType',
            'pilot',
            'instructor',
            'parameters',
            'fuelSupplies.location',
            'fuelSupplies.createdBy',
            'inFlightRefills.location',
            'inFlightRefills.createdBy',
            'waitingTimes',
            'operationalExpenses.airport',
            'collectionPayments',
            'operation.flights.route',
            'passengers',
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
        $this->resetSupplyForm();
        $this->resetRefillForm();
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
        $dates = app(FlightDateTimeConverter::class);
        $parameters = $this->flight->parameters;

        $this->actualDepartureAt = $dates->rawUtcAttributeToLocalInput($this->flight, 'actual_departure_at')
            ?: $dates->rawUtcAttributeToLocalInput($this->flight, 'scheduled_departure_at');
        $this->actualArrivalAt = $dates->rawUtcAttributeToLocalInput($this->flight, 'actual_arrival_at')
            ?: $dates->rawUtcAttributeToLocalInput($this->flight, 'scheduled_arrival_at');
        $this->hobbsStart = $parameters?->hobbs_start ?? $this->flight->aircraft?->current_hobbs_hours;
        $this->hobbsEnd = $parameters?->hobbs_end;
        $this->flightStart = $parameters?->flight_start ?? $this->flight->aircraft?->current_flight_hours;
        $this->flightEnd = $parameters?->flight_end;
        $this->fuelBefore = $parameters?->fuel_before;
        $this->fuelAfter = $parameters?->fuel_after;
        $this->parameterNotes = $parameters?->notes;
        $this->noIncidentsDeclared = (bool) $parameters?->no_incidents_declared;
    }

    private function syncManagementForm(): void
    {
        $dates = app(FlightDateTimeConverter::class);

        $this->manageScheduledDepartureAt = $dates->rawUtcAttributeToLocalInput($this->flight, 'scheduled_departure_at');
        $this->manageScheduledArrivalAt = $dates->rawUtcAttributeToLocalInput($this->flight, 'scheduled_arrival_at');
        $this->managePilotId = $this->flight->pilot_id;
        $this->manageInstructorId = $this->flight->instructor_id;
        $this->managePassengerCount = $this->flight->passenger_count;
        $this->manageDispatchNotes = $this->flight->dispatch_notes;
        $this->rescheduleScheduledDepartureAt = $this->manageScheduledDepartureAt;
        $this->rescheduleScheduledArrivalAt = $this->manageScheduledArrivalAt;
    }

    private function resetSupplyForm(): void
    {
        $this->supplyId = null;
        $this->supplyLocationId = null;
        $this->supplyMovementDate = now('America/Guayaquil')->toDateString();
        $this->supplyGallons = '0';
        $this->supplyUnitCost = '0';
        $this->supplyNotes = null;
    }

    private function resetRefillForm(): void
    {
        $this->refillId = null;
        $this->refillLocationId = null;
        $this->refillOccurredAt = now('America/Guayaquil')->format('Y-m-d\TH:i');
        $this->refillGallons = '0';
        $this->refillUnitCost = (string) ($this->flight->aircraft?->fuel_unit_cost ?? '0.0000');
        $this->refillReferenceNumber = null;
        $this->refillNotes = null;
    }

    private function resetCostForms(): void
    {
        $now = now('America/Guayaquil');
        $this->waitingStartedAt = $now->format('Y-m-d\\TH:i');
        $this->waitingEndedAt = $this->waitingStartedAt;
        $this->waitingNotes = null;
        $this->expenseAirportId = null;
        $this->expenseCategory = 'per_diem';
        $this->expenseDescription = '';
        $this->expenseDate = $now->toDateString();
        $this->expenseQuantity = '1.00';
        $this->expenseUnitAmount = '0.0000';
        $this->expenseBillable = false;
        $this->expenseInternal = true;
        $this->expenseIncluded = false;
        $this->expenseTaxable = false;
        $this->expenseReference = null;
        $this->expenseNotes = null;
    }

    private function parameterFormMode(): string
    {
        return match ($this->flight->status) {
            FlightStatus::Authorized => 'initial',
            FlightStatus::InFlight, FlightStatus::Landed, FlightStatus::PostFlight => 'final',
            default => 'none',
        };
    }

    private function parameterDatasetComplete(Flight $flight): bool
    {
        $flight->loadMissing(['parameters']);

        return $flight->actual_departure_at !== null
            && $flight->actual_arrival_at !== null
            && $flight->parameters?->hobbs_start !== null
            && $flight->parameters?->hobbs_end !== null
            && $flight->parameters?->flight_start !== null
            && $flight->parameters?->flight_end !== null
            && $flight->parameters?->fuel_before !== null
            && $flight->parameters?->fuel_after !== null;
    }

    /**
     * @return array{label: string, href: string}
     */
    private function requirementAction(string $message): array
    {
        $message = Str::lower($message);

        if (Str::contains($message, ['checklist', 'ítems críticos', 'items criticos'])) {
            return ['label' => 'Abrir Checklist', 'href' => '#checklist'];
        }

        if (Str::contains($message, ['parámetro', 'parametro', 'hora real', 'lectura', 'hobbs', 'flight', 'combustible', 'aterrizaje'])) {
            return ['label' => 'Abrir Registrar parámetros', 'href' => '#registrar-parametros'];
        }

        if (Str::contains($message, ['abastecimiento', 'refill'])) {
            return ['label' => 'Abrir combustible', 'href' => '#abastecimientos-combustible'];
        }

        if (Str::contains($message, ['aeronave', 'piloto', 'instructor', 'programada', 'programadas', 'salida y llegada'])) {
            return ['label' => 'Abrir Programación y tripulación', 'href' => '#programacion-tripulacion'];
        }

        if (Str::contains($message, ['costo', 'costos', 'ingreso', 'financiero', 'administrativo'])) {
            return ['label' => 'Abrir Cierre administrativo', 'href' => '#cierre-administrativo'];
        }

        return ['label' => 'Revisar detalle', 'href' => '#flujo-vuelo'];
    }
}
