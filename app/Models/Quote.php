<?php

namespace App\Models;

use App\Enums\Quotes\QuoteStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'base_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'surcharge_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'pricing_snapshot' => 'array',
            'billing_snapshot' => 'array',
            'approved_at' => 'datetime',
            'converted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function billingProfile()
    {
        return $this->belongsTo(BillingProfile::class);
    }

    public function tariffVersion()
    {
        return $this->belongsTo(TariffVersion::class);
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function flightType()
    {
        return $this->belongsTo(FlightType::class);
    }

    public function charges()
    {
        return $this->hasMany(QuoteCharge::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(QuoteStatusHistory::class);
    }

    public function flight()
    {
        return $this->hasOne(Flight::class);
    }
}
