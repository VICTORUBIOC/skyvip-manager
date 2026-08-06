<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteAssociatedCost extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_amount' => 'decimal:4',
            'total_amount' => 'decimal:2',
            'is_billable' => 'boolean',
            'is_internal_cost' => 'boolean',
            'is_taxable' => 'boolean',
            'snapshot' => 'array',
        ];
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function concept()
    {
        return $this->belongsTo(QuoteCostConcept::class, 'quote_cost_concept_id');
    }
}
