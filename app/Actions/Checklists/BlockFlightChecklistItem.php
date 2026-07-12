<?php

namespace App\Actions\Checklists;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\FlightChecklistItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BlockFlightChecklistItem
{
    public function __construct(private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts) {}

    public function handle(User $actor, FlightChecklistItem $item, ?string $notes = null): FlightChecklistItem
    {
        return DB::transaction(function () use ($actor, $item, $notes): FlightChecklistItem {
            $checklist = $item->flightChecklist()->firstOrFail();

            Gate::forUser($actor)->authorize('execute', $checklist);

            $item->forceFill([
                'status' => ChecklistStatus::Blocked,
                'completed_by_user_id' => $actor->id,
                'completed_at' => now(),
                'notes' => $notes,
            ])->save();

            if ($item->is_critical_snapshot) {
                $checklist->update([
                    'status' => ChecklistStatus::Blocked,
                    'notes' => $notes,
                ]);
            }

            $this->evaluateFlightAlerts->handle($checklist->flight()->firstOrFail());

            return $item->refresh();
        });
    }
}
