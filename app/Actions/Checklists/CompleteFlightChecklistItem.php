<?php

namespace App\Actions\Checklists;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\FlightChecklistItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class CompleteFlightChecklistItem
{
    public function __construct(private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts) {}

    public function handle(User $actor, FlightChecklistItem $item, ?string $notes = null): FlightChecklistItem
    {
        return DB::transaction(function () use ($actor, $item, $notes): FlightChecklistItem {
            $checklist = $item->flightChecklist()->with(['items'])->firstOrFail();

            Gate::forUser($actor)->authorize('execute', $checklist);

            if ($checklist->status === ChecklistStatus::Blocked) {
                throw new RuntimeException('Blocked checklist items cannot be completed until the checklist is reviewed.');
            }

            $item->forceFill([
                'status' => ChecklistStatus::Completed,
                'completed_by_user_id' => $actor->id,
                'completed_at' => now(),
                'notes' => $notes,
            ])->save();

            $checklist->load(['items']);

            if ($checklist->items->every(fn (FlightChecklistItem $item): bool => $item->status === ChecklistStatus::Completed)) {
                $checklist->forceFill([
                    'status' => ChecklistStatus::Completed,
                    'completed_by_user_id' => $actor->id,
                    'completed_at' => now(),
                ])->save();
            } elseif ($checklist->status === ChecklistStatus::Pending) {
                $checklist->forceFill([
                    'status' => ChecklistStatus::InProgress,
                    'started_by_user_id' => $actor->id,
                    'started_at' => now(),
                ])->save();
            }

            $this->evaluateFlightAlerts->handle($checklist->flight()->firstOrFail());

            return $item->refresh();
        });
    }
}
