<?php

namespace App\Actions\Flights;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\FlightWaitingTime;
use App\Models\User;
use App\Models\WaitingTimeSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaveFlightWaitingTime
{
    public function handle(User $actor, Flight $flight, CarbonInterface $startedAt, CarbonInterface $endedAt, ?string $notes = null, ?FlightWaitingTime $record = null): FlightWaitingTime
    {
        Gate::forUser($actor)->authorize('update', $flight);
        if (in_array($flight->status, [FlightStatus::OperationallyClosed, FlightStatus::Closed], true)) {
            throw new InvalidArgumentException('No se pueden registrar esperas en un vuelo cerrado.');
        }
        $minutes = $startedAt->diffInMinutes($endedAt, false);
        if ($minutes < 0) {
            throw new InvalidArgumentException('La hora final de espera no puede ser anterior a la inicial.');
        }
        $setting = $this->settingFor($startedAt->toDateString());
        $grace = min($minutes, $setting->grace_minutes);
        $billable = $minutes - $grace;
        $hours = $this->hours($billable);
        $amount = $this->amount($billable, (string) $setting->hourly_rate);

        return DB::transaction(function () use ($actor, $flight, $record, $startedAt, $endedAt, $minutes, $setting, $grace, $billable, $hours, $amount, $notes): FlightWaitingTime {
            $attributes = [
                'flight_id' => $flight->id, 'waiting_time_setting_id' => $setting->id,
                'started_at' => $startedAt, 'ended_at' => $endedAt, 'total_minutes' => $minutes,
                'grace_minutes' => $grace, 'billable_minutes' => $billable, 'billable_hours' => $hours,
                'hourly_rate' => $setting->hourly_rate, 'total_amount' => $amount,
                'is_billable' => $setting->is_billable, 'is_internal_cost' => $setting->is_internal_cost,
                'is_taxable' => $setting->is_taxable, 'notes' => $notes,
                'snapshot' => ['setting_id' => $setting->id, 'hourly_rate' => (string) $setting->hourly_rate, 'grace_minutes' => $setting->grace_minutes, 'is_billable' => $setting->is_billable, 'is_internal_cost' => $setting->is_internal_cost, 'is_taxable' => $setting->is_taxable, 'effective_from' => $setting->effective_from?->toDateString()],
            ];

            if ($record instanceof FlightWaitingTime) {
                $record->forceFill($attributes)->save();
                return $record->refresh();
            }

            return FlightWaitingTime::query()->create($attributes + ['created_by_user_id' => $actor->id])->refresh();
        });
    }

    private function settingFor(string $date): WaitingTimeSetting
    {
        $setting = WaitingTimeSetting::query()->where('is_active', true)->whereDate('effective_from', '<=', $date)
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date))
            ->orderByDesc('effective_from')->first();
        if (! $setting instanceof WaitingTimeSetting) {
            throw new InvalidArgumentException('No existe una configuración activa de horas de espera para la fecha indicada.');
        }
        return $setting;
    }

    private function hours(int $minutes): string
    {
        $units = intdiv(($minutes * 10000) + 30, 60);
        return intdiv($units, 10000).'.'.str_pad((string) ($units % 10000), 4, '0', STR_PAD_LEFT);
    }

    private function amount(int $minutes, string $rate): string
    {
        preg_match('/^(\d+)(?:\.(\d{1,4}))?$/', $rate, $parts);
        $rateUnits = ((int) ($parts[1] ?? 0) * 10000) + (int) str_pad($parts[2] ?? '', 4, '0');
        $cents = intdiv(($minutes * $rateUnits) + 300000, 600000);
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
