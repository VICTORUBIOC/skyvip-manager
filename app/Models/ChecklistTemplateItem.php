<?php

namespace App\Models;

use App\Enums\Checklists\ChecklistDataType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChecklistTemplateItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_critical' => 'boolean',
            'data_type' => ChecklistDataType::class,
        ];
    }

    public function template()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function flightChecklistItems()
    {
        return $this->hasMany(FlightChecklistItem::class);
    }
}
