<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelAdvance extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_paid' => 'decimal:2', 'credited_gallons' => 'decimal:2', 'unit_cost' => 'decimal:4'];
    }

    public function location() { return $this->belongsTo(FuelLocation::class, 'fuel_location_id'); }
    public function loads() { return $this->hasMany(FuelTankerLoad::class); }
    public function applications() { return $this->hasMany(FuelAdvanceApplication::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
