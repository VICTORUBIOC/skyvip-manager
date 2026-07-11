<?php

namespace App\Models;

use App\Enums\Maintenance\MaintenanceCounterBasis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRule extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'counter_basis' => MaintenanceCounterBasis::class,
            'interval_hours' => 'decimal:2',
            'interval_days' => 'integer',
            'blocks_aircraft' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function aircraftModel()
    {
        return $this->belongsTo(AircraftModel::class);
    }

    public function events()
    {
        return $this->hasMany(MaintenanceEvent::class);
    }
}
