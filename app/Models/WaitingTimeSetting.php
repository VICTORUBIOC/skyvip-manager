<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingTimeSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['hourly_rate' => 'decimal:4', 'is_billable' => 'boolean', 'is_internal_cost' => 'boolean', 'is_taxable' => 'boolean', 'is_active' => 'boolean', 'effective_from' => 'date', 'effective_until' => 'date'];
    }
}
