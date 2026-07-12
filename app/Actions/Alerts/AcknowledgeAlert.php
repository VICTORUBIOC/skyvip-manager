<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AcknowledgeAlert
{
    public function handle(Alert $alert, User $actor): Alert
    {
        return DB::transaction(function () use ($alert, $actor): Alert {
            if ($alert->status === AlertStatus::Resolved) {
                return $alert->refresh();
            }

            $alert->update([
                'status' => AlertStatus::Acknowledged,
                'acknowledged_at' => now(),
                'acknowledged_by_user_id' => $actor->id,
            ]);

            return $alert->refresh();
        });
    }
}
