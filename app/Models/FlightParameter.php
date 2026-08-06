<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightParameter extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hobbs_start' => 'decimal:2',
            'hobbs_end' => 'decimal:2',
            'flight_start' => 'decimal:2',
            'flight_end' => 'decimal:2',
            'fuel_before' => 'decimal:2',
            'fuel_after' => 'decimal:2',
            'fuel_consumed' => 'decimal:2',
            'no_incidents_declared' => 'boolean',
        ];
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }
}
