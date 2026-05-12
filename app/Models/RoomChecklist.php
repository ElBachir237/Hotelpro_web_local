<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomChecklist extends Model
{
    protected $fillable = [
        'room_id',
        'cleaning_session_id',
        'agent_id',
        'started_at',
        'completed_at',
        'forced_by',
        'force_note',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function cleaningSession(): BelongsTo
    {
        return $this->belongsTo(CleaningSession::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function forcedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forced_by');
    }

    public function itemResults(): HasMany
    {
        return $this->hasMany(ChecklistItemResult::class, 'room_checklist_id');
    }

    /** Tous les points obligatoires sont-ils cochés ? */
    public function isComplete(): bool
    {
        $templateIds = ChecklistTemplate::where('room_type_id', $this->room->room_type_id)
            ->where('hotel_id', $this->room->hotel_id)
            ->where('is_mandatory', true)
            ->where('active', true)
            ->pluck('id');

        if ($templateIds->isEmpty()) {
            return true;
        }

        $checkedIds = $this->itemResults()->where('checked', true)->pluck('checklist_template_id');
        return $templateIds->diff($checkedIds)->isEmpty();
    }
}
