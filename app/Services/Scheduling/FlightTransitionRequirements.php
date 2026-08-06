<?php

namespace App\Services\Scheduling;

use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\MaintenanceEvent;
use App\Services\Fuel\FlightFuelConsumptionCalculator;

class FlightTransitionRequirements
{
    public function __construct(private readonly FlightFuelConsumptionCalculator $fuelConsumption) {}

    /**
     * @return list<FlightStatus>
     */
    public function workflow(): array
    {
        return [
            FlightStatus::PendingAssignment,
            FlightStatus::Scheduled,
            FlightStatus::PreFlight,
            FlightStatus::Authorized,
            FlightStatus::InFlight,
            FlightStatus::Landed,
            FlightStatus::PostFlight,
            FlightStatus::OperationallyClosed,
            FlightStatus::Closed,
        ];
    }

    public function nextStatus(FlightStatus $status): ?FlightStatus
    {
        return match ($status) {
            FlightStatus::PendingAssignment => FlightStatus::Scheduled,
            FlightStatus::Scheduled => FlightStatus::PreFlight,
            FlightStatus::PreFlight => FlightStatus::Authorized,
            FlightStatus::Authorized => FlightStatus::InFlight,
            FlightStatus::InFlight => FlightStatus::Landed,
            FlightStatus::Landed => FlightStatus::PostFlight,
            FlightStatus::PostFlight => FlightStatus::OperationallyClosed,
            FlightStatus::OperationallyClosed => FlightStatus::Closed,
            default => null,
        };
    }

    public function actionLabel(FlightStatus $status): ?string
    {
        return match ($status) {
            FlightStatus::PendingAssignment => 'Guardar programación y tripulación',
            FlightStatus::Scheduled => 'Preparar checklist pre-vuelo',
            FlightStatus::PreFlight => 'Autorizar despacho del vuelo',
            FlightStatus::Authorized => 'Registrar salida e iniciar vuelo',
            FlightStatus::InFlight => 'Registrar aterrizaje y lecturas finales',
            FlightStatus::Landed => 'Confirmar post-vuelo',
            FlightStatus::PostFlight => 'Cerrar operación y generar derivados',
            FlightStatus::OperationallyClosed => 'Cerrar administración y finanzas',
            default => null,
        };
    }

    /**
     * @return array{complete: list<string>, pending: list<string>, blocking: list<string>, next: ?FlightStatus}
     */
    public function summarize(Flight $flight, ?FlightStatus $toStatus = null): array
    {
        $flight->loadMissing([
            'aircraft',
            'flightType',
            'parameters',
            'checklists.items',
            'maintenanceEvents.rule',
            'financialEntries',
            'quote',
            'inFlightRefills',
        ]);

        $toStatus ??= $this->nextStatus($flight->status);

        if (! $toStatus instanceof FlightStatus) {
            return [
                'complete' => [],
                'pending' => [],
                'blocking' => [],
                'next' => null,
            ];
        }

        $summary = [
            'complete' => [],
            'pending' => [],
            'blocking' => [],
            'next' => $toStatus,
        ];

        foreach ($this->requirements($flight, $toStatus) as $requirement) {
            $summary[$requirement['met'] ? 'complete' : ($requirement['blocking'] ? 'blocking' : 'pending')][] = $requirement['message'];
        }

        return $summary;
    }

    public function canAdvance(Flight $flight, ?FlightStatus $toStatus = null): bool
    {
        $summary = $this->summarize($flight, $toStatus);

        return $summary['next'] instanceof FlightStatus
            && $summary['pending'] === []
            && $summary['blocking'] === [];
    }

    /**
     * @return list<string>
     */
    public function missingMessages(Flight $flight, ?FlightStatus $toStatus = null): array
    {
        $summary = $this->summarize($flight, $toStatus);

        return [
            ...$summary['pending'],
            ...$summary['blocking'],
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function requirements(Flight $flight, FlightStatus $toStatus): array
    {
        return match ($toStatus) {
            FlightStatus::Scheduled => $this->scheduleRequirements($flight),
            FlightStatus::PreFlight => $this->preFlightRequirements($flight),
            FlightStatus::Authorized => $this->authorizationRequirements($flight),
            FlightStatus::InFlight => $this->inFlightRequirements($flight),
            FlightStatus::Landed => $this->landingRequirements($flight),
            FlightStatus::PostFlight => $this->postFlightRequirements($flight),
            FlightStatus::OperationallyClosed => $this->operationalClosureRequirements($flight),
            FlightStatus::Closed => $this->administrativeClosureRequirements($flight),
            default => [],
        };
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function scheduleRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Aeronave heredada asignada.', $flight->aircraft_id !== null, true),
            $this->requirement('Piloto asignado.', $flight->pilot_id !== null, true),
            $this->requirement('Instructor asignado cuando aplica entrenamiento.', ! $this->requiresInstructor($flight) || $flight->instructor_id !== null, true),
            $this->requirement('Salida y llegada programadas.', $flight->scheduled_departure_at !== null && $flight->scheduled_arrival_at !== null, true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function preFlightRequirements(Flight $flight): array
    {
        return [
            ...$this->scheduleRequirements($flight),
            $this->requirement('Checklist completo cuando está asociado.', $this->checklistsSatisfiedWhenAssociated($flight), true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function authorizationRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Ítems críticos previos completados.', ! $this->hasCriticalPendingChecklistItems($flight), true),
            $this->requirement('Aeronave disponible.', (bool) $flight->aircraft?->is_active, true),
            $this->requirement('Sin mantenimiento bloqueante abierto.', ! $this->hasBlockingMaintenance($flight), true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function inFlightRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Parámetros iniciales registrados.', $flight->parameters?->hobbs_start !== null && $flight->parameters?->flight_start !== null && $flight->parameters?->fuel_before !== null, true),
            $this->requirement('Hora real de salida registrada.', $flight->actual_departure_at !== null, true),
            $this->requirement('Checklist pre-vuelo completo cuando está asociado.', $this->checklistsSatisfiedWhenAssociated($flight), true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function landingRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Hora real de llegada registrada.', $flight->actual_arrival_at !== null, true),
            $this->requirement('Lecturas finales Hobbs, Flight y combustible registradas.', $flight->parameters?->hobbs_end !== null && $flight->parameters?->flight_end !== null && $flight->parameters?->fuel_after !== null, false),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function postFlightRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Datos básicos del aterrizaje registrados.', $flight->actual_arrival_at !== null, true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function operationalClosureRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Checklist completo cuando está asociado.', $this->checklistsSatisfiedWhenAssociated($flight), true),
            $this->requirement('Sin ítems críticos pendientes.', ! $this->hasCriticalPendingChecklistItems($flight), true),
            $this->requirement('Salida y llegada real registradas.', $flight->actual_departure_at !== null && $flight->actual_arrival_at !== null, true),
            $this->requirement('Hobbs completo.', $flight->parameters?->hobbs_start !== null && $flight->parameters?->hobbs_end !== null && $flight->parameters?->hobbs_minutes !== null, true),
            $this->requirement('Flight completo.', $flight->parameters?->flight_start !== null && $flight->parameters?->flight_end !== null && $flight->parameters?->flight_minutes !== null, true),
            $this->requirement('Combustible completo.', $flight->parameters?->fuel_before !== null && $flight->parameters?->fuel_after !== null && $flight->parameters?->fuel_consumed !== null, true),
            $this->requirement('Cálculo de combustible válido.', $this->fuelIsValid($flight), true),
            $this->requirement('Abastecimiento posterior declarado, incluso en cero galones.', $flight->fuelSupplies()->exists(), true),
            $this->requirement('Novedades registradas o declaradas como inexistentes.', filled($flight->parameters?->notes) || (bool) $flight->parameters?->no_incidents_declared, true),
            $this->requirement('Sin checklist bloqueado.', $this->blockedChecklistsCount($flight) === 0, true),
        ];
    }

    /**
     * @return list<array{message: string, met: bool, blocking: bool}>
     */
    private function administrativeClosureRequirements(Flight $flight): array
    {
        return [
            $this->requirement('Costos administrativos se registran con el modelo financiero actual.', true, false),
            $this->requirement('Ingreso confirmado según el modelo actual de cotización o entradas existentes.', true, false),
        ];
    }

    private function requirement(string $message, bool $met, bool $blocking): array
    {
        return compact('message', 'met', 'blocking');
    }

    private function requiresInstructor(Flight $flight): bool
    {
        return (bool) $flight->flightType?->is_training;
    }

    private function allChecklistsCompleted(Flight $flight): bool
    {
        return $flight->checklists->isNotEmpty()
            && $flight->checklists->every(fn (FlightChecklist $checklist): bool => $checklist->status === ChecklistStatus::Completed);
    }

    private function checklistsSatisfiedWhenAssociated(Flight $flight): bool
    {
        return $flight->checklists->isEmpty() || $this->allChecklistsCompleted($flight);
    }

    private function hasCriticalPendingChecklistItems(Flight $flight): bool
    {
        return $flight->checklists->contains(fn (FlightChecklist $checklist): bool => $checklist->items->contains(
            fn ($item): bool => $item->is_critical_snapshot && $item->status !== ChecklistStatus::Completed
        ));
    }

    private function blockedChecklistsCount(Flight $flight): int
    {
        return $flight->checklists
            ->filter(fn (FlightChecklist $checklist): bool => $checklist->status === ChecklistStatus::Blocked)
            ->count();
    }

    private function hasBlockingMaintenance(Flight $flight): bool
    {
        return $flight->maintenanceEvents->contains(
            fn (MaintenanceEvent $event): bool => $event->status === MaintenanceEventStatus::Open
                && (bool) $event->rule?->blocks_aircraft
        );
    }

    private function fuelIsValid(Flight $flight): bool
    {
        try {
            $this->fuelConsumption->calculate($flight);

            return true;
        } catch (\InvalidArgumentException) {
            return false;
        }
    }
}
