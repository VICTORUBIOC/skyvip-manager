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
            'commercial_departure_at' => 'datetime',
            'commercial_return_at' => 'datetime',
            'is_round_trip' => 'boolean',
            'passenger_count' => 'integer',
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

    public function passengers()
    {
        return $this->hasMany(QuotePassenger::class)->orderBy('id');
    }

    public function associatedCosts()
    {
        return $this->hasMany(QuoteAssociatedCost::class)->orderBy('sort_order');
    }

    public function documents()
    {
        return $this->hasMany(QuoteDocument::class)->latest('generated_at');
    }

    public function collectionPayments()
    {
        return $this->hasMany(CollectionPayment::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(QuoteStatusHistory::class);
    }

    public function reschedules()
    {
        return $this->hasMany(QuoteReschedule::class)->latest('rescheduled_at');
    }

    public function flight()
    {
        return $this->hasOne(Flight::class)->orderBy('leg_number');
    }

    public function flights()
    {
        return $this->hasMany(Flight::class)->orderBy('leg_number');
    }

    public function operation()
    {
        return $this->hasOne(FlightOperation::class);
    }
}
