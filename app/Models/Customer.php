<?php

namespace App\Models;

use App\Enums\Customers\CustomerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'customer_type' => CustomerType::class,
            'is_active' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        if ($this->customer_type === CustomerType::Company) {
            return $this->trade_name ?: $this->legal_name ?: $this->name;
        }

        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: $this->name;
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    public function flights()
    {
        return $this->hasMany(Flight::class);
    }

    public function billingProfiles()
    {
        return $this->hasMany(BillingProfile::class);
    }

    public function defaultBillingProfile()
    {
        return $this->hasOne(BillingProfile::class)->where('is_default', true);
    }
}
