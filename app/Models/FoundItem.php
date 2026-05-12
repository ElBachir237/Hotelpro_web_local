<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\HotelScope;

class FoundItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'hotel_id',
        'room_id',
        'location',
        'description',
        'found_at',
        'storage_location',
        'status',
        'guest_name',
        'notes',
        'created_by'
    ];

    protected $casts = [
        'found_at' => 'date'
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new HotelScope());
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
