<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use Illuminate\Support\Facades\DB;

final class ReopenAlert
{
    public function handle(Alert $alert): Alert
    {
        return DB::transaction(function () use ($alert): Alert {
            $alert->update([
                'status' => AlertStatus::Open,
                'acknowledged_at' => null,
                'acknowledged_by_user_id' => null,
                'resolved_at' => null,
                'resolved_by_user_id' => null,
                'resolution_notes' => null,
            ]);

            return $alert->refresh();
        });
    }
}
