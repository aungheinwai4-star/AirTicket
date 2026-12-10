<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatRule extends BaseModel
{
    protected $fillable = ['name', 'seat_class_id', 'action', 'description', 'conditions'];
    protected $casts = ['seat_class_id' => 'integer', 'conditions' => 'array'];
    public function seatClass(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'seat_class_id'); }
}
