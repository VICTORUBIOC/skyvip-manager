<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteFlightPatternLeg extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function pattern()
    {
        return $this->belongsTo(QuoteFlightPattern::class, 'quote_flight_pattern_id');
    }
}
