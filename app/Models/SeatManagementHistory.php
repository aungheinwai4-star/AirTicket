<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatManagementHistory extends BaseModel
{
    protected $fillable = ['user_id', 'seat_layout_id', 'action', 'aircraft', 'details'];
    protected $casts = ['user_id' => 'integer', 'seat_layout_id' => 'integer'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function layout(): BelongsTo { return $this->belongsTo(SeatLayout::class, 'seat_layout_id'); }
}
