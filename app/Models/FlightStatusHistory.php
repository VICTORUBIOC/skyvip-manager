<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightStatusHistory extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }
}
