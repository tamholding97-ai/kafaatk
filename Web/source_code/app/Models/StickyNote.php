<?php

namespace App\Models;

use Carbon\Carbon;

class StickyNote extends BaseModel
{
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'color',
        'priority',
        'is_pinned',
    ];

    public function getCreatedAtAttribute()
    {
        return $this->attributes['created_at'] ? Carbon::parse($this->attributes['created_at'])->format('m F Y') : null;
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            1 => 'Low',
            2 => 'Medium',
            3 => 'High',
            default => 'Unknown',
        };
    }
}
