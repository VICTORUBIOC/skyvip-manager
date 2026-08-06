<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FuelLocation extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function advances()
    {
        return $this->hasMany(FuelAdvance::class);
    }

    public function tankerLoads()
    {
        return $this->hasMany(FuelTankerLoad::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function movements()
    {
        return $this->hasMany(FuelMovement::class);
    }

    public function airport()
    {
        return $this->belongsTo(Airport::class);
    }
}
