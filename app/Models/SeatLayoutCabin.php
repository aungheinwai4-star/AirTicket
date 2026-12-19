<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatLayoutCabin extends BaseModel
{
    protected $fillable = ['seat_layout_id', 'airline_id', 'aircraft_id', 'cabin_id'];

    protected $casts = [
        'seat_layout_id' => 'integer',
        'airline_id' => 'integer',
        'aircraft_id' => 'integer',
        'cabin_id' => 'integer',
    ];

    public function layout(): BelongsTo
    {
        return $this->belongsTo(SeatLayout::class, 'seat_layout_id');
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function cabin(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'cabin_id');
    }
}
