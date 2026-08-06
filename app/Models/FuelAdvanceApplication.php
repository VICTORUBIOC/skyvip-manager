<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelAdvanceApplication extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['gallons_applied' => 'decimal:2', 'amount_applied' => 'decimal:2'];
    }

    public function advance() { return $this->belongsTo(FuelAdvance::class, 'fuel_advance_id'); }
    public function movement() { return $this->belongsTo(FuelMovement::class, 'fuel_movement_id'); }
}
