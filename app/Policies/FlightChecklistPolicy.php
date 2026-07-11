<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\User;

class FlightChecklistPolicy
{
    public function view(User $user, FlightChecklist $checklist): bool
    {
        $checklist->loadMissing(['flight']);

        return $checklist->flight instanceof Flight
            && $user->can(PermissionName::ViewFlights->value)
            && $user->can('view', $checklist->flight);
    }

    public function execute(User $user, FlightChecklist $checklist): bool
    {
        return $user->can(PermissionName::ExecuteChecklists->value)
            && $this->view($user, $checklist);
    }
}
