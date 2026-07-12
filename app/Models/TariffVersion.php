<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TariffVersion extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'tax_percentage' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function hourlyRates()
    {
        return $this->hasMany(AircraftHourlyRate::class);
    }

    public function routeEstimates()
    {
        return $this->hasMany(AircraftRouteEstimate::class);
    }

    public function surcharges()
    {
        return $this->hasMany(TariffSurcharge::class);
    }

    public function paymentMethods()
    {
        return $this->hasMany(TariffPaymentMethod::class);
    }
}
