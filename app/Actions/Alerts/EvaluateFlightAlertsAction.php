<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\MaintenanceEvent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EvaluateFlightAlertsAction
{
    public function __construct(private readonly UpsertOperationalAlert $upsertOperationalAlert) {}

    /**
     * @return Collection<int, Alert>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing([
            'aircraft',
            'flightType',
            'checklists.items',
            'maintenanceEvents.rule',
        ]);

        return DB::transaction(function () use ($flight): Collection {
            $alerts = new Collection;

            foreach ([
                $this->missingChecklist($flight),
                $this->criticalChecklistPending($flight),
                $this->pilotMissing($flight),
                $this->instructorMissing($flight),
                $this->aircraftBlocked($flight),
                $this->administrativeClosurePending($flight),
            ] as $alert) {
                if ($alert instanceof Alert) {
                    $alerts->push($alert);
                }
            }

            foreach ($this->maintenanceAlerts($flight) as $alert) {
                $alerts->push($alert);
            }

            return $alerts;
        });
    }

    private function missingChecklist(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::ChecklistTemplateMissing->value.':'.$flight->id;

        if ($flight->checklists->isNotEmpty()) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: checklist generado.');

            return null;
        }

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::ChecklistTemplateMissing,
            fingerprint: $fingerprint,
            severity: AlertSeverity::High,
            title: 'Checklist de vuelo pendiente',
            message: 'El vuelo no tiene checklist generado.',
            flight: $flight,
        );
    }

    private function criticalChecklistPending(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::CriticalChecklistPending->value.':'.$flight->id;
        $checklist = $flight->checklists
            ->first(fn (FlightChecklist $checklist): bool => $checklist->items->contains(
                fn ($item): bool => $item->is_critical_snapshot && $item->status !== ChecklistStatus::Completed
            ));

        if (! $checklist instanceof FlightChecklist) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: items criticos completados.');

            return null;
        }

        $blocked = $checklist->items->contains(
            fn ($item): bool => $item->is_critical_snapshot && $item->status === ChecklistStatus::Blocked
        );

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::CriticalChecklistPending,
            fingerprint: $fingerprint,
            severity: $blocked ? AlertSeverity::Critical : AlertSeverity::High,
            title: $blocked ? 'Checklist critico bloqueado' : 'Checklist critico pendiente',
            message: 'Existen items criticos de checklist sin completar.',
            flight: $flight,
            checklist: $checklist,
        );
    }

    private function pilotMissing(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::PilotMissing->value.':'.$flight->id;

        if ($flight->pilot_id !== null) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: piloto asignado.');

            return null;
        }

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::PilotMissing,
            fingerprint: $fingerprint,
            severity: AlertSeverity::High,
            title: 'Piloto pendiente de asignacion',
            message: 'El vuelo no tiene piloto asignado.',
            flight: $flight,
        );
    }

    private function instructorMissing(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::InstructorMissing->value.':'.$flight->id;

        if ($flight->flightType?->is_training !== true || $flight->instructor_id !== null) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: instructor requerido asignado o vuelo no escuela.');

            return null;
        }

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::InstructorMissing,
            fingerprint: $fingerprint,
            severity: AlertSeverity::High,
            title: 'Instructor pendiente de asignacion',
            message: 'El vuelo de entrenamiento no tiene instructor asignado.',
            flight: $flight,
        );
    }

    private function aircraftBlocked(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::AircraftBlocked->value.':'.$flight->id;

        if ($flight->aircraft?->is_active !== false) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: aeronave activa.');

            return null;
        }

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::AircraftBlocked,
            fingerprint: $fingerprint,
            severity: AlertSeverity::Critical,
            title: 'Aeronave inactiva asignada',
            message: 'El vuelo tiene asignada una aeronave marcada como inactiva.',
            flight: $flight,
        );
    }

    private function administrativeClosurePending(Flight $flight): ?Alert
    {
        $fingerprint = AlertSource::AdministrativeClosurePending->value.':'.$flight->id;

        if ($flight->status !== FlightStatus::OperationallyClosed) {
            $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: cierre administrativo no pendiente.');

            return null;
        }

        return $this->upsertOperationalAlert->handle(
            type: AlertSource::AdministrativeClosurePending,
            fingerprint: $fingerprint,
            severity: AlertSeverity::Medium,
            title: 'Cierre administrativo pendiente',
            message: 'El vuelo ya tiene cierre operacional y espera cierre administrativo.',
            flight: $flight,
        );
    }

    /**
     * @return Collection<int, Alert>
     */
    private function maintenanceAlerts(Flight $flight): Collection
    {
        $alerts = new Collection;

        $flight->maintenanceEvents
            ->each(function (MaintenanceEvent $event) use ($alerts, $flight): void {
                $fingerprint = AlertSource::MaintenanceEvent->value.':'.$event->id;

                if ($event->status !== MaintenanceEventStatus::Open) {
                    $this->upsertOperationalAlert->resolveFingerprint($fingerprint, 'Condicion resuelta: evento de mantenimiento no abierto.');

                    return;
                }

                $blocks = $event->rule?->blocks_aircraft === true;

                $alerts->push($this->upsertOperationalAlert->handle(
                    type: AlertSource::MaintenanceEvent,
                    fingerprint: $fingerprint,
                    severity: $blocks ? AlertSeverity::Critical : AlertSeverity::Medium,
                    title: $blocks ? 'Mantenimiento bloqueante abierto' : 'Mantenimiento abierto',
                    message: $event->title,
                    flight: $flight,
                    aircraftId: $event->aircraft_id,
                ));
            });

        return $alerts;
    }
}
