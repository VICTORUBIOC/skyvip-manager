<?php

namespace App\Actions\Flights;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Actions\Alerts\GenerateOperationalAlertsForFlight;
use App\Actions\Fuel\IssueFuelForFlight;
use App\Actions\Maintenance\GenerateMaintenanceEventsForFlight;
use App\Actions\Maintenance\UpdateAircraftCountersFromFlight;
use App\Actions\Students\CreditStudentFlightHours;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightParameter;
use App\Models\User;
use App\Services\Fuel\FlightFuelConsumptionCalculator;
use App\Services\Scheduling\FlightTransitionRequirements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class OperationallyCloseFlight
{
    public function __construct(
        private readonly CreditStudentFlightHours $creditStudentFlightHours,
        private readonly IssueFuelForFlight $issueFuelForFlight,
        private readonly UpdateAircraftCountersFromFlight $updateAircraftCountersFromFlight,
        private readonly GenerateMaintenanceEventsForFlight $generateMaintenanceEventsForFlight,
        private readonly GenerateOperationalAlertsForFlight $generateOperationalAlertsForFlight,
        private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts,
        private readonly FlightTransitionRequirements $requirements,
        private readonly FlightFuelConsumptionCalculator $fuelConsumption,
    ) {}

    public function handle(User $actor, Flight $flight, ?string $notes = null): Flight
    {
        Gate::forUser($actor)->authorize('operationallyClose', $flight);

        $flight->loadMissing(['parameters', 'checklists', 'statusHistory']);

        if (in_array($flight->status, [FlightStatus::OperationallyClosed, FlightStatus::Closed], true)) {
            return $flight->refresh()->load(['parameters', 'checklists', 'statusHistory']);
        }

        if ($flight->status !== FlightStatus::PostFlight) {
            throw new InvalidArgumentException('Only post-flight flights can be operationally closed.');
        }

        $this->assertTransitionRequirements($flight);
        $this->assertCalculatedParameters($flight->parameters);
        $this->fuelConsumption->calculate($flight->load('inFlightRefills'));
        $this->assertChecklistsClosed($flight);
        $this->assertFuelSupplyDeclared($flight);

        return DB::transaction(function () use ($actor, $flight, $notes): Flight {
            $fromStatus = $flight->status;

            $flight->forceFill([
                'status' => FlightStatus::OperationallyClosed,
                'operationally_closed_at' => now(),
            ])->save();

            $flight->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => FlightStatus::OperationallyClosed,
                'changed_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            $this->creditStudentFlightHours->handle($flight->refresh());
            $this->issueFuelForFlight->handle($actor, $flight->refresh());
            $this->updateAircraftCountersFromFlight->handle($flight->refresh());
            $this->generateMaintenanceEventsForFlight->handle($flight->refresh());
            $this->generateOperationalAlertsForFlight->handle($flight->refresh());
            $this->evaluateFlightAlerts->handle($flight->refresh());

            return $flight->refresh()->load(['parameters', 'checklists', 'statusHistory']);
        });
    }

    private function assertTransitionRequirements(Flight $flight): void
    {
        $missing = $this->requirements->missingMessages($flight, FlightStatus::OperationallyClosed);

        if ($missing !== []) {
            throw new InvalidArgumentException(implode(' ', $missing));
        }
    }

    private function assertCalculatedParameters(?FlightParameter $parameters): void
    {
        if (! $parameters instanceof FlightParameter
            || $parameters->hobbs_minutes === null
            || $parameters->flight_minutes === null
            || $parameters->fuel_consumed === null) {
            throw new InvalidArgumentException('Calculated flight parameters are required before operational closure.');
        }
    }

    private function assertChecklistsClosed(Flight $flight): void
    {
        $flight->loadMissing(['checklists.items']);

        if ($flight->checklists->isEmpty()) {
            return;
        }

        $blockedChecklist = $flight->checklists
            ->first(fn (FlightChecklist $checklist): bool => $checklist->status === ChecklistStatus::Blocked);

        if ($blockedChecklist instanceof FlightChecklist) {
            throw new InvalidArgumentException('Blocked flight checklists must be resolved before operational closure.');
        }

        $criticalPendingChecklist = $flight->checklists
            ->first(fn (FlightChecklist $checklist): bool => $checklist->items->contains(
                fn ($item): bool => $item->is_critical_snapshot && $item->status !== ChecklistStatus::Completed
            ));

        if ($criticalPendingChecklist instanceof FlightChecklist) {
            throw new InvalidArgumentException('Critical checklist items must be completed before operational closure.');
        }

        $requiredPendingChecklist = $flight->checklists
            ->first(fn (FlightChecklist $checklist): bool => $checklist->items->contains(
                fn ($item): bool => $item->is_required_snapshot && $item->status !== ChecklistStatus::Completed
            ));

        if ($requiredPendingChecklist instanceof FlightChecklist) {
            throw new InvalidArgumentException('Required checklist items must be completed before operational closure.');
        }

        $pendingChecklist = $flight->checklists
            ->first(fn (FlightChecklist $checklist): bool => $checklist->status !== ChecklistStatus::Completed);

        if ($pendingChecklist instanceof FlightChecklist) {
            throw new InvalidArgumentException('Flight checklists must be completed before operational closure.');
        }
    }

    private function assertFuelSupplyDeclared(Flight $flight): void
    {
        if (! $flight->fuelSupplies()->exists()) {
            throw new InvalidArgumentException('Registre el abastecimiento de combustible, incluso cuando la cantidad sea 0.');
        }
    }
}
