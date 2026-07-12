<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function displayName(): string
    {
        return $this->customer?->displayName() ?: $this->name;
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function flights()
    {
        return $this->hasMany(Flight::class);
    }
}
