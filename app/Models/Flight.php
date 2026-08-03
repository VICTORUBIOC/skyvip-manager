<?php

namespace App\Models;

use App\Enums\Flights\FlightStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flight extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => FlightStatus::class,
            'scheduled_departure_at' => 'datetime',
            'scheduled_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'operationally_closed_at' => 'datetime',
            'administratively_closed_at' => 'datetime',
        ];
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function flightType()
    {
        return $this->belongsTo(FlightType::class);
    }

    public function pilot()
    {
        return $this->belongsTo(Pilot::class);
    }

    public function instructor()
    {
        return $this->belongsTo(Pilot::class, 'instructor_id');
    }

    public function parameters()
    {
        return $this->hasOne(FlightParameter::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(FlightStatusHistory::class);
    }

    public function checklists()
    {
        return $this->hasMany(FlightChecklist::class);
    }

    public function fuelMovements()
    {
        return $this->hasMany(FuelMovement::class);
    }

    public function fuelSupplies()
    {
        return $this->hasMany(FuelMovement::class)
            ->where('type', \App\Enums\Fuel\FuelMovementType::Supply->value);
    }

    public function financialEntries()
    {
        return $this->hasMany(FlightFinancialEntry::class);
    }

    public function maintenanceEvents()
    {
        return $this->hasMany(MaintenanceEvent::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
