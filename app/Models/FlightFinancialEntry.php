<?php

namespace App\Models;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightFinancialEntry extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'category' => FinancialCategory::class,
            'source' => FinancialEntrySource::class,
            'amount' => 'decimal:2',
            'snapshot' => 'array',
        ];
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }
}
