<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightType extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_training' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function flights()
    {
        return $this->hasMany(Flight::class);
    }
}
