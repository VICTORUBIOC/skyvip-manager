<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteFlightPattern extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_round_trip' => 'boolean', 'is_active' => 'boolean'];
    }

    public function legs()
    {
        return $this->hasMany(QuoteFlightPatternLeg::class)->orderBy('sequence');
    }
}
