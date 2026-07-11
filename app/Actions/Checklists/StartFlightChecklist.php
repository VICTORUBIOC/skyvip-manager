<?php

namespace App\Actions\Checklists;

use App\Enums\Checklists\ChecklistStatus;
use App\Models\FlightChecklist;
use App\Models\User;

class StartFlightChecklist
{
    public function handle(User $actor, FlightChecklist $checklist): FlightChecklist
    {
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
