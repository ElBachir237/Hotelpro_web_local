<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    protected $fillable = [
        'hotel_id',
        'report_date',
        'data',
        'generated_at',
    ];

    protected $casts = [
        'report_date' => 'date',
        'data' => 'array',
        'generated_at' => 'datetime',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }
}
