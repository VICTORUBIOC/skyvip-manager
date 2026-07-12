<?php

namespace App\Actions\Checklists;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\Alert;
use App\Models\ChecklistTemplate;
use App\Models\Flight;
use App\Models\FlightChecklist;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GenerateFlightChecklist
{
    public function handle(Flight $flight, ?ChecklistTemplate $template = null): ?FlightChecklist
    {
        $existing = FlightChecklist::query()
            ->where('flight_id', $flight->id)
            ->first();

        if ($existing instanceof FlightChecklist) {
            return $existing->load(['items']);
        }

        $template ??= $this->compatibleTemplate($flight);

        if (! $template instanceof ChecklistTemplate) {
            $this->recordMissingTemplateAlert($flight);

            return null;
        }

        return DB::transaction(function () use ($flight, $template): FlightChecklist {
            $checklist = FlightChecklist::query()->create([
                'flight_id' => $flight->id,
                'checklist_template_id' => $template->id,
                'status' => ChecklistStatus::Pending,
                'name_snapshot' => $template->name,
                'phase_snapshot' => $template->phase,
                'responsible_role_snapshot' => $template->responsible_role,
                'version_snapshot' => $template->version,
            ]);

            foreach ($template->items()->orderBy('sort_order')->get() as $item) {
                $checklist->items()->create([
                    'checklist_template_item_id' => $item->id,
                    'status' => ChecklistStatus::Pending,
                    'section_snapshot' => $item->section,
                    'label_snapshot' => $item->label,
                    'description_snapshot' => $item->description,
                    'responsible_role_snapshot' => $item->responsible_role,
                    'data_type_snapshot' => $item->data_type,
                    'is_required_snapshot' => $item->is_required,
                    'is_critical_snapshot' => $item->is_critical,
                    'sort_order' => $item->sort_order,
                ]);
            }

            return $checklist->refresh()->load(['items']);
        });
    }

    private function compatibleTemplate(Flight $flight): ?ChecklistTemplate
    {
        $flight->loadMissing(['aircraft.aircraftModel', 'flightType']);

        $aircraftModelId = $flight->aircraft?->aircraft_model_id;
        $flightTypeId = $flight->flight_type_id;

        /** @var Collection<int, ChecklistTemplate> $templates */
        $templates = ChecklistTemplate::query()
            ->with(['items'])
            ->where('is_active', true)
            ->where(function ($query) use ($aircraftModelId): void {
                $query->whereNull('aircraft_model_id')
                    ->when($aircraftModelId !== null, fn ($nested) => $nested->orWhere('aircraft_model_id', $aircraftModelId));
            })
            ->where(function ($query) use ($flightTypeId): void {
                $query->whereNull('flight_type_id')
                    ->when($flightTypeId !== null, fn ($nested) => $nested->orWhere('flight_type_id', $flightTypeId));
            })
            ->get();

        return $templates
            ->sortByDesc(fn (ChecklistTemplate $template): int => $this->compatibilityScore($template, $aircraftModelId, $flightTypeId))
            ->first();
    }

    private function compatibilityScore(ChecklistTemplate $template, ?int $aircraftModelId, ?int $flightTypeId): int
    {
        $score = $template->version;

        if ($aircraftModelId !== null && $template->aircraft_model_id === $aircraftModelId) {
            $score += 1000;
        }

        if ($flightTypeId !== null && $template->flight_type_id === $flightTypeId) {
            $score += 1000;
        }

        return $score;
    }

    private function recordMissingTemplateAlert(Flight $flight): void
    {
        Alert::query()->updateOrCreate(
            ['source' => AlertSource::ChecklistTemplateMissing->value.':'.$flight->id],
            [
                'severity' => AlertSeverity::Warning,
                'title' => 'Plantilla de checklist faltante',
                'message' => 'No existe una plantilla activa compatible para el vuelo demo.',
                'status' => AlertStatus::Open,
                'flight_id' => $flight->id,
                'aircraft_id' => $flight->aircraft_id,
            ],
        );
    }
}
