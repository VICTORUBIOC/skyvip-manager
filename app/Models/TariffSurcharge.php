<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TariffSurcharge extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'aircraft_id' => 'integer',
            'route_id' => 'integer',
            'amount' => 'decimal:2',
            'percentage' => 'decimal:3',
            'is_active' => 'boolean',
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

    public function route()
    {
        return $this->belongsTo(Route::class);
    }
}
