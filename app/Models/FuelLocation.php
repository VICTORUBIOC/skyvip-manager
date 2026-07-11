<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FuelLocation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function movements()
    {
        return $this->hasMany(FuelMovement::class);
    }

    public function airport()
    {
        return $this->belongsTo(Airport::class);
    }
}
