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
                'name' => $data->name,
                'phase' => $data->phase,
                'version' => $data->version,
                'is_active' => $data->isActive,
                'notes' => $data->notes,
            ]);

            foreach ($data->items as $index => $item) {
                $template->items()->create([
                    'section' => $item->section,
                    'label' => $item->label,
                    'description' => $item->description,
                    'is_required' => $item->isRequired,
                    'is_critical' => $item->isCritical,
                    'sort_order' => $index + 1,
                ]);
            }

            return $template->refresh()->load(['items']);
        });
    }
}
