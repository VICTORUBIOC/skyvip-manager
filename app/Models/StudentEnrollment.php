<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'completed_on' => 'date',
            'credited_flight_hours' => 'decimal:2',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function program()
    {
        return $this->belongsTo(StudentProgram::class, 'student_program_id');
    }

    public function flightCredits()
    {
        return $this->hasMany(StudentFlightCredit::class);
    }
}
