<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItemResult extends Model
{
    protected $fillable = [
        'room_checklist_id',
        'checklist_template_id',
        'checked',
        'note',
        'checked_at',
    ];

    protected $casts = [
        'checked' => 'boolean',
        'checked_at' => 'datetime',
    ];

    public function roomChecklist(): BelongsTo
    {
        return $this->belongsTo(RoomChecklist::class);
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class);
    }
}
