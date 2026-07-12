<?php

namespace App\Actions\Alerts;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightChecklist;
use Illuminate\Support\Facades\DB;

class UpsertOperationalAlert
{
    public function handle(
        AlertSource $type,
        string $fingerprint,
        AlertSeverity $severity,
        string $title,
        ?string $message = null,
        ?Flight $flight = null,
        ?int $aircraftId = null,
        ?FlightChecklist $checklist = null,
    ): Alert {
        return DB::transaction(function () use ($type, $fingerprint, $severity, $title, $message, $flight, $aircraftId, $checklist): Alert {
            $alert = Alert::query()
                ->where('fingerprint', $fingerprint)
                ->orWhere('source', $fingerprint)
                ->first();

            $status = $alert instanceof Alert && $alert->status !== AlertStatus::Resolved
                ? $alert->status
                : AlertStatus::Open;

            $attributes = [
                'type' => $type->value,
                'source' => $fingerprint,
                'fingerprint' => $fingerprint,
                'severity' => $severity,
                'title' => $title,
                'message' => $message,
                'status' => $status,
                'flight_id' => $flight?->id,
                'aircraft_id' => $aircraftId ?? $flight?->aircraft_id,
                'flight_checklist_id' => $checklist?->id,
                'detected_at' => $alert?->detected_at ?? now(),
            ];

            if ($status === AlertStatus::Open) {
                $attributes['acknowledged_at'] = null;
                $attributes['acknowledged_by_user_id'] = null;
            }

            if ($alert instanceof Alert && $alert->status === AlertStatus::Resolved) {
                $attributes['resolved_at'] = null;
                $attributes['resolved_by_user_id'] = null;
                $attributes['resolution_notes'] = null;
            }

            if ($alert instanceof Alert) {
                $alert->update($attributes);
            } else {
                $alert = Alert::query()->create($attributes);
            }

            return $alert->refresh()->load(['flight', 'aircraft', 'flightChecklist']);
        });
    }

    public function resolveFingerprint(string $fingerprint, ?string $notes = null): ?Alert
    {
        return DB::transaction(function () use ($fingerprint, $notes): ?Alert {
            $alert = Alert::query()
                ->where('fingerprint', $fingerprint)
                ->orWhere('source', $fingerprint)
                ->first();

            if (! $alert instanceof Alert || $alert->status === AlertStatus::Resolved) {
                return $alert;
            }

            $alert->update([
                'status' => AlertStatus::Resolved,
                'resolved_at' => now(),
                'resolution_notes' => $notes,
            ]);

            return $alert->refresh();
        });
    }
}
