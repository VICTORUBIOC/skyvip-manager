<?php

namespace App\Actions\Checklists;

use App\Enums\Checklists\ChecklistStatus;
use App\Models\ChecklistTemplate;
use App\Models\Flight;
use App\Models\FlightChecklist;
use Illuminate\Support\Facades\DB;

class GenerateFlightChecklist
{
    public function handle(Flight $flight, ChecklistTemplate $template): FlightChecklist
    {
        $existing = FlightChecklist::query()
            ->where('flight_id', $flight->id)
            ->where('checklist_template_id', $template->id)
            ->first();

        if ($existing instanceof FlightChecklist) {
            return $existing->load(['items']);
        }

        return DB::transaction(function () use ($flight, $template): FlightChecklist {
            $checklist = FlightChecklist::query()->create([
                'flight_id' => $flight->id,
                'checklist_template_id' => $template->id,
                'status' => ChecklistStatus::Pending,
                'name_snapshot' => $template->name,
                'phase_snapshot' => $template->phase,
                'version_snapshot' => $template->version,
            ]);

            foreach ($template->items()->orderBy('sort_order')->get() as $item) {
                $checklist->items()->create([
                    'checklist_template_item_id' => $item->id,
                    'status' => ChecklistStatus::Pending,
                    'section_snapshot' => $item->section,
                    'label_snapshot' => $item->label,
                    'description_snapshot' => $item->description,
                    'is_required_snapshot' => $item->is_required,
                    'is_critical_snapshot' => $item->is_critical,
                    'sort_order' => $item->sort_order,
                ]);
            }

            return $checklist->refresh()->load(['items']);
        });
    }
}
