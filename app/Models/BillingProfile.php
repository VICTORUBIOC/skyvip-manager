<?php

namespace App\Models;

use App\Enums\Customers\CustomerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillingProfile extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'profile_type' => CustomerType::class,
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'billing_profile_id' => $this->id,
            'profile_type' => $this->profile_type?->value,
            'identification_type' => $this->identification_type,
            'identification_number' => $this->identification_number,
            'billing_name' => $this->billing_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'is_default' => $this->is_default,
        ];
    }
}
