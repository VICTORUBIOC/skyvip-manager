<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use Illuminate\Support\Facades\DB;

final class ResolveAlert
{
    public function handle(Alert $alert): Alert
    {
        return DB::transaction(function () use ($alert): Alert {
            $alert->update([
                'status' => AlertStatus::Resolved,
                'resolved_at' => now(),
            ]);

            return $alert->refresh();
        });
    }
}
