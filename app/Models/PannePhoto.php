<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PannePhoto extends Model
{
    protected $table = 'panne_photos';

    protected $fillable = [
        'panne_id',
        'file_path',
        'type',
        'uploaded_by',
    ];

    public function panne(): BelongsTo
    {
        return $this->belongsTo(Panne::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getPublicUrlAttribute(): string
    {
        if (str_starts_with($this->file_path, '/')) {
            return $this->file_path;
        }

        return Storage::disk('public')->url($this->file_path);
    }
}
