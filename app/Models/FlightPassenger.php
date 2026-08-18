<?php

namespace App\Models;

use App\Enums\Passengers\PassengerDocumentType;
use Illuminate\Database\Eloquent\Model;

class FlightPassenger extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_type' => PassengerDocumentType::class,
        ];
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }

    public function quotePassenger()
    {
        return $this->belongsTo(QuotePassenger::class);
    }
}
