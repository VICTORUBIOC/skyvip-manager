<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AircraftRouteEstimate extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function tariffVersion()
    {
        return $this->belongsTo(TariffVersion::class);
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }
}
