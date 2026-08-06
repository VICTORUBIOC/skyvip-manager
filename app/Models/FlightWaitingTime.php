<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightWaitingTime extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'billable_hours' => 'decimal:4', 'hourly_rate' => 'decimal:4', 'total_amount' => 'decimal:2', 'is_billable' => 'boolean', 'is_internal_cost' => 'boolean', 'is_taxable' => 'boolean', 'snapshot' => 'array'];
    }

    public function flight() { return $this->belongsTo(Flight::class); }
    public function setting() { return $this->belongsTo(WaitingTimeSetting::class, 'waiting_time_setting_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
