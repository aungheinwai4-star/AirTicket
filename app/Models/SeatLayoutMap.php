<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatLayoutMap extends BaseModel
{
    protected $fillable = ['seat_layout_id', 'seat_map'];
    protected $casts = ['seat_layout_id' => 'integer', 'seat_map' => 'array'];
    public function layout(): BelongsTo { return $this->belongsTo(SeatLayout::class, 'seat_layout_id'); }
}
