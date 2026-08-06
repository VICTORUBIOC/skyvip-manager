<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CollectionPayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount' => 'decimal:2', 'voided_at' => 'datetime'];
    }

    public function customer() { return $this->belongsTo(Customer::class); }
    public function quote() { return $this->belongsTo(Quote::class); }
    public function flight() { return $this->belongsTo(Flight::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function voidedBy() { return $this->belongsTo(User::class, 'voided_by_user_id'); }
    public function isValid(): bool { return $this->status === 'valid'; }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', 'valid')->whereNull('voided_at');
    }
}
