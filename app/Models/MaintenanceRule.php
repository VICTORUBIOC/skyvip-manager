<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRule extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'interval_hours' => 'decimal:2',
            'blocks_aircraft' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function events()
    {
        return $this->hasMany(MaintenanceEvent::class);
    }
}
