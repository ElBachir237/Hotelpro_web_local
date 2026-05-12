<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Relogement extends Model
{
    protected $fillable = [
        'reservation_id',
        'old_room_id',
        'new_room_id',
        'panne_id',
        'reason',
        'moved_at',
        'moved_by',
    ];

    protected $casts = [
        'moved_at' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function oldRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'old_room_id');
    }

    public function newRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'new_room_id');
    }

    public function panne(): BelongsTo
    {
        return $this->belongsTo(Panne::class);
    }

    public function movedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
