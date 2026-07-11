<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceEvent extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'due_hobbs_hours' => 'decimal:2',
            'due_flight_hours' => 'decimal:2',
            'due_on' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }
}
