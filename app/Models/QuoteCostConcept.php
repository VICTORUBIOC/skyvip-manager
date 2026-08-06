<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteCostConcept extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_billable_by_default' => 'boolean',
            'is_internal_cost_by_default' => 'boolean',
            'is_taxable_by_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
