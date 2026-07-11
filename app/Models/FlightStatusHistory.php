<?php

namespace App\Models;

use App\Enums\Flights\FlightStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'flight_status_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_status' => FlightStatus::class,
            'to_status' => FlightStatus::class,
        ];
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }
}
