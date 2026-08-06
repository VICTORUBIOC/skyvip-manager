<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightOperationalExpense extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expense_date' => 'date', 'quantity' => 'decimal:2', 'unit_amount' => 'decimal:4', 'total_amount' => 'decimal:2', 'is_billable' => 'boolean', 'is_internal_cost' => 'boolean', 'is_included' => 'boolean', 'is_taxable' => 'boolean', 'snapshot' => 'array'];
    }

    public function flight() { return $this->belongsTo(Flight::class); }
    public function airport() { return $this->belongsTo(Airport::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
