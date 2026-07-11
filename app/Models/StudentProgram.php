<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentProgram extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'target_flight_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }
}
