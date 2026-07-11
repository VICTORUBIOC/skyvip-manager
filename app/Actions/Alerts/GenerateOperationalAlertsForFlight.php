<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FuelMovement;
use App\Models\MaintenanceEvent;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GenerateOperationalAlertsForFlight
{
    /**
     * @return Collection<int, Alert>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing(['fuelMovements', 'maintenanceEvents.rule']);

        return DB::transaction(function () use ($flight): Collection {
            $alerts = new Collection;

            $fuelAlert = $this->fuelConsumptionAlert($flight);
            if ($fuelAlert instanceof Alert) {
                $alerts->push($fuelAlert);
            }

            foreach ($this->maintenanceAlerts($flight) as $alert) {
                $alerts->push($alert);
            }

            return $alerts;
        });
    }

    private function fuelConsumptionAlert(Flight $flight): ?Alert
    {
        $threshold = DecimalQuantity::fromString(
            (string) config('skyvip.alerts.fuel_consumption_warning_quantity', '0.00'),
            'Fuel alert threshold',
        );

        $movement = $flight->fuelMovements
            ->first(fn (FuelMovement $movement): bool => $movement->source === config('skyvip.fuel.flight_consumption_source', 'flight_consumption'));

        if (! $movement instanceof FuelMovement) {
            return null;
        }

        $quantity = DecimalQuantity::fromString((string) $movement->quantity, 'Fuel alert quantity');

        if ($quantity->minorUnits === 0 || $quantity->isLowerThan($threshold)) {
            return null;
        }

        return $this->upsertAlert(
            source: AlertSource::FuelConsumption->value.':'.$flight->id,
            severity: AlertSeverity::Warning,
            title: 'Consumo de combustible demo',
            message: 'Consumo registrado: '.$quantity->value.'. Umbral demo: '.$threshold->value.'.',
            flight: $flight,
        );
    }

    /**
     * @return Collection<int, Alert>
     */
    private function maintenanceAlerts(Flight $flight): Collection
    {
        $alerts = new Collection;

        $events = $flight->maintenanceEvents
            ->filter(fn (MaintenanceEvent $event): bool => $event->status === MaintenanceEventStatus::Open);

        foreach ($events as $event) {
            $blocks = $event->rule?->blocks_aircraft === true;

            $alerts->push($this->upsertAlert(
                source: AlertSource::MaintenanceEvent->value.':'.$event->id,
                severity: $blocks ? AlertSeverity::Critical : AlertSeverity::Info,
                title: $blocks ? 'Bloqueo demo de mantenimiento' : 'Mantenimiento demo pendiente',
                message: $event->title,
                flight: $flight,
                aircraftId: $event->aircraft_id,
            ));
        }

        return $alerts;
    }

    private function upsertAlert(
        string $source,
        AlertSeverity $severity,
        string $title,
        string $message,
        Flight $flight,
        ?int $aircraftId = null,
    ): Alert {
        return Alert::query()
            ->updateOrCreate(
                ['source' => $source],
                [
                    'severity' => $severity,
                    'title' => $title,
                    'message' => $message,
                    'status' => AlertStatus::Open,
                    'flight_id' => $flight->id,
                    'aircraft_id' => $aircraftId ?? $flight->aircraft_id,
                ],
            )
            ->refresh()
            ->load(['flight', 'aircraft']);
    }
}
