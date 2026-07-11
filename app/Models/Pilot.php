<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pilot extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function flightsAsPilot()
    {
        return $this->hasMany(Flight::class, 'pilot_id');
    }

    public function flightsAsInstructor()
    {
        return $this->hasMany(Flight::class, 'instructor_id');
    }
}
