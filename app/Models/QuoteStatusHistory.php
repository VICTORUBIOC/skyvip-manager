<?php

namespace App\Models;

use App\Enums\Quotes\QuoteStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'quote_status_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_status' => QuoteStatus::class,
            'to_status' => QuoteStatus::class,
        ];
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function changedByUser()
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
