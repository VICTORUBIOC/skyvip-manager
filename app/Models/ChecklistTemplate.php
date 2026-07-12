<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChecklistTemplate extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function items()
    {
        return $this->hasMany(ChecklistTemplateItem::class);
    }

    public function flightType()
    {
        return $this->belongsTo(FlightType::class);
    }

    public function aircraftModel()
    {
        return $this->belongsTo(AircraftModel::class);
    }
}
