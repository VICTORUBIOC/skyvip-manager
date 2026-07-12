<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ResolveAlert
{
    public function handle(Alert $alert, ?User $actor = null, ?string $notes = null): Alert
    {
        return DB::transaction(function () use ($alert, $actor, $notes): Alert {
            $alert->update([
                'status' => AlertStatus::Resolved,
                'resolved_at' => now(),
                'resolved_by_user_id' => $actor?->id,
                'resolution_notes' => $notes,
            ]);

            return $alert->refresh();
        });
    }
}
