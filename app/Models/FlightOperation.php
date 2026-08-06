<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightOperation extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function pattern()
    {
        return $this->belongsTo(QuoteFlightPattern::class, 'quote_flight_pattern_id');
    }

    public function flights()
    {
        return $this->hasMany(Flight::class)->orderBy('leg_number');
    }
}
