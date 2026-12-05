<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends BaseModel
{
    protected $fillable = [
        'booking_seat_id',
        'ticket_status_id',
        'ticket_number',
        'issued_at',
    ];

    protected $casts = [
        'booking_seat_id' => 'integer',
        'ticket_status_id' => 'integer',
        'issued_at' => 'datetime',
    ];

    public function bookingSeat(): BelongsTo
    {
        return $this->belongsTo(BookingSeat::class);
    }

    public function ticketStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'ticket_status_id');
    }
}
