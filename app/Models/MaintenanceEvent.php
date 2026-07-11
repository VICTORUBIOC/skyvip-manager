<?php

namespace App\Models;

use App\Enums\Maintenance\MaintenanceEventStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceEvent extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => MaintenanceEventStatus::class,
            'due_hobbs_hours' => 'decimal:2',
            'due_flight_hours' => 'decimal:2',
            'due_on' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }

    public function rule()
    {
        return $this->belongsTo(MaintenanceRule::class, 'maintenance_rule_id');
    }
}
