<?php

namespace App\Models;

use App\Enums\Passengers\PassengerDocumentType;
use Illuminate\Database\Eloquent\Model;

class QuotePassenger extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_type' => PassengerDocumentType::class,
        ];
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }
}
