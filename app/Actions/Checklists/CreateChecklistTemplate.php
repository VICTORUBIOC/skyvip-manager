<?php

namespace App\Actions\Checklists;

use App\Models\ChecklistTemplate;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateChecklistTemplate
{
    public function handle(ChecklistTemplateData $data): ChecklistTemplate
    {
        if ($data->items === []) {
            throw new InvalidArgumentException('Checklist template requires at least one item.');
        }

        return DB::transaction(function () use ($data): ChecklistTemplate {
            $template = ChecklistTemplate::query()->create([
                'aircraft_model_id' => $data->aircraftModelId,
                'flight_type_id' => $data->flightTypeId,
                'name' => $data->name,
                'phase' => $data->phase,
                'responsible_role' => $data->responsibleRole,
                'version' => $data->version,
                'is_active' => $data->isActive,
                'notes' => $data->notes,
            ]);

            foreach ($data->items as $index => $item) {
                $template->items()->create([
                    'section' => $item->section,
                    'label' => $item->label,
                    'description' => $item->description,
                    'responsible_role' => $item->responsibleRole,
                    'data_type' => $item->dataType,
                    'is_required' => $item->isRequired,
                    'is_critical' => $item->isCritical,
                    'sort_order' => $item->sortOrder ?? $index + 1,
                ]);
            }

            return $template->refresh()->load(['items']);
        });
    }
}
