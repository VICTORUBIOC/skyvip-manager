<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Airport extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function originRoutes()
    {
        return $this->hasMany(Route::class, 'origin_airport_id');
    }

    public function destinationRoutes()
    {
        return $this->hasMany(Route::class, 'destination_airport_id');
    }

    public function fuelLocations()
    {
        return $this->hasMany(FuelLocation::class);
    }
}
