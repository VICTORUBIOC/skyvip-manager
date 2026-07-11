<?php

namespace App\Models;

use App\Enums\Checklists\ChecklistStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightChecklistItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => ChecklistStatus::class,
            'is_required_snapshot' => 'boolean',
            'is_critical_snapshot' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function flightChecklist()
    {
        return $this->belongsTo(FlightChecklist::class);
    }
}
