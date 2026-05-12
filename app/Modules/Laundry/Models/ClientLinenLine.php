<?php

namespace App\Modules\Laundry\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientLinenLine extends Model
{
    protected $table = 'client_linen_lines';

    protected $fillable = [
        'client_linen_id',
        'laundry_item_type_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function clientLinen(): BelongsTo
    {
        return $this->belongsTo(ClientLinen::class);
    }

    public function itemType(): BelongsTo
    {
        return $this->belongsTo(LaundryItemType::class, 'laundry_item_type_id');
    }
}
