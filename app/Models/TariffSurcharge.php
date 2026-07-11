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
            'amount' => 'decimal:2',
            'percentage' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function tariffVersion()
    {
        return $this->belongsTo(TariffVersion::class);
    }
}
