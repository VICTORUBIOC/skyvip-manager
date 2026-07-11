<?php

namespace App\Actions\Checklists;

use App\Enums\Checklists\ChecklistStatus;
use App\Models\FlightChecklist;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class StartFlightChecklist
{
    public function handle(User $actor, FlightChecklist $checklist): FlightChecklist
    {
        Gate::forUser($actor)->authorize('execute', $checklist);

        if ($checklist->status !== ChecklistStatus::Pending) {
            return $checklist->refresh();
        }

        $checklist->forceFill([
            'status' => ChecklistStatus::InProgress,
            'started_by_user_id' => $actor->id,
            'started_at' => now(),
        ])->save();

        return $checklist->refresh();
    }
}
