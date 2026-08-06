<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelTankerLoad extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'gallons' => 'decimal:2', 'total_amount' => 'decimal:2', 'unit_cost' => 'decimal:4'];
    }

    public function location() { return $this->belongsTo(FuelLocation::class, 'fuel_location_id'); }
    public function advance() { return $this->belongsTo(FuelAdvance::class, 'fuel_advance_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
