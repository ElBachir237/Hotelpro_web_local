<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplate extends Model
{
    protected $fillable = [
        'hotel_id',
        'room_type_id',
        'label',
        'is_mandatory',
        'display_order',
        'can_add_note',
        'active',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'can_add_note' => 'boolean',
        'active' => 'boolean',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function itemResults(): HasMany
    {
        return $this->hasMany(ChecklistItemResult::class, 'checklist_template_id');
    }
}
