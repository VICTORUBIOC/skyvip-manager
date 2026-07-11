<?php

namespace App\Actions\Maintenance;

use App\Enums\Maintenance\MaintenanceCounterBasis;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Models\Flight;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GenerateMaintenanceEventsForFlight
{
    /**
     * @return Collection<int, MaintenanceEvent>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing(['aircraft']);

        return DB::transaction(function () use ($flight): Collection {
            $rules = MaintenanceRule::query()
                ->where('is_active', true)
                ->where(function ($query) use ($flight): void {
                    $query->where('aircraft_id', $flight->aircraft_id)
                        ->orWhere(function ($query) use ($flight): void {
                            $query->whereNull('aircraft_id')
                                ->where('aircraft_model_id', $flight->aircraft->aircraft_model_id);
                        });
                })
                ->orderBy('id')
                ->get();

            $events = new Collection;

            foreach ($rules as $rule) {
                $due = $this->dueValues($flight, $rule);

                if ($due === []) {
                    continue;
                }

                $events->push($this->upsertOpenEvent($flight, $rule, $due));
            }

            return $events;
        });
    }

    /**
     * @return array{due_hobbs_hours?: string|null, due_flight_hours?: string|null, due_on?: string|null}
     */
    private function dueValues(Flight $flight, MaintenanceRule $rule): array
    {
        $due = [
            'due_hobbs_hours' => null,
            'due_flight_hours' => null,
            'due_on' => null,
        ];

        if ($rule->interval_hours !== null && $rule->counter_basis instanceof MaintenanceCounterBasis) {
            $interval = DecimalQuantity::fromString((string) $rule->interval_hours, 'Maintenance interval hours');

            if ($rule->counter_basis === MaintenanceCounterBasis::Hobbs) {
                $due['due_hobbs_hours'] = DecimalQuantity::fromString(
                    (string) $flight->aircraft->current_hobbs_hours,
                    'Aircraft Hobbs',
                )->plus($interval)->value;
            }

            if ($rule->counter_basis === MaintenanceCounterBasis::Flight) {
                $due['due_flight_hours'] = DecimalQuantity::fromString(
                    (string) $flight->aircraft->current_flight_hours,
                    'Aircraft Flight',
                )->plus($interval)->value;
            }
        }

        if ($rule->interval_days !== null) {
            $basisDate = $flight->actual_arrival_at ?? $flight->operationally_closed_at ?? now();
            $due['due_on'] = $basisDate->copy()->addDays($rule->interval_days)->toDateString();
        }

        return array_filter($due, fn (?string $value): bool => $value !== null);
    }

    /**
     * @param  array{due_hobbs_hours?: string|null, due_flight_hours?: string|null, due_on?: string|null}  $due
     */
    private function upsertOpenEvent(Flight $flight, MaintenanceRule $rule, array $due): MaintenanceEvent
    {
        $blocks = $rule->blocks_aircraft === true;
        $title = ($blocks ? 'Bloqueo demo mantenimiento: ' : 'Proximo mantenimiento demo: ').$rule->name;

        return MaintenanceEvent::query()
            ->updateOrCreate(
                [
                    'maintenance_rule_id' => $rule->id,
                    'aircraft_id' => $flight->aircraft_id,
                    'status' => MaintenanceEventStatus::Open->value,
                ],
                array_merge($due, [
                    'flight_id' => $flight->id,
                    'title' => $title,
                    'completed_at' => null,
                    'notes' => $blocks
                        ? 'Bloqueo demo provisional generado desde regla configurada; no desactiva la aeronave automaticamente.'
                        : 'Evento demo provisional generado desde regla configurada.',
                ]),
            )
            ->refresh()
            ->load(['aircraft', 'flight', 'rule']);
    }
}
