<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AircraftHourlyRate extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'minimum_hours' => 'decimal:2',
        ];
    }

    public function tariffVersion()
    {
        return $this->belongsTo(TariffVersion::class);
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }
}
