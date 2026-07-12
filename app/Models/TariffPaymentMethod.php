<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TariffPaymentMethod extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'discount_percentage' => 'decimal:3',
            'surcharge_percentage' => 'decimal:3',
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function tariffVersion()
    {
        return $this->belongsTo(TariffVersion::class);
    }
}
