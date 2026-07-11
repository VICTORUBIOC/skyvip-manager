<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AircraftModel extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function aircraft()
    {
        return $this->hasMany(Aircraft::class);
    }

    public function checklistTemplates()
    {
        return $this->hasMany(ChecklistTemplate::class);
    }

    public function maintenanceRules()
    {
        return $this->hasMany(MaintenanceRule::class);
    }
}
