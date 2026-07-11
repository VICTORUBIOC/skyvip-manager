<?php

namespace App\Models;

use App\Enums\Fuel\FuelMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FuelMovement extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => FuelMovementType::class,
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:4',
            'occurred_at' => 'datetime',
        ];
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }

    public function location()
    {
        return $this->belongsTo(FuelLocation::class, 'fuel_location_id');
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }
}
