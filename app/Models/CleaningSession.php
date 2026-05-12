<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CleaningSession extends Model
{
    protected $fillable = [
        'hotel_id',
        'session_date',
        'created_by',
        'status',
        'notes',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function roomAssignments(): HasMany
    {
        return $this->hasMany(RoomAssignment::class, 'cleaning_session_id');
    }

    public function roomChecklists(): HasMany
    {
        return $this->hasMany(RoomChecklist::class, 'cleaning_session_id');
    }

    public function scopeForHotel($query, int $hotelId)
    {
        return $query->where('hotel_id', $hotelId);
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('session_date', $date);
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }
}
