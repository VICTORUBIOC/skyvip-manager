<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aircraft extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'current_hobbs_hours' => 'decimal:2',
            'current_flight_hours' => 'decimal:2',
            'fuel_unit_cost' => 'decimal:4',
            'aircraft_hourly_cost' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function aircraftModel()
    {
        return $this->belongsTo(AircraftModel::class);
    }

    public function flights()
    {
        return $this->hasMany(Flight::class);
    }

    public function fuelMovements()
    {
        return $this->hasMany(FuelMovement::class);
    }

    public function maintenanceEvents()
    {
        return $this->hasMany(MaintenanceEvent::class);
    }
}
