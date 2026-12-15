<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCancellationPassenger extends BaseModel
{
    protected $fillable = [
        'booking_cancellation_id',
        'booking_passenger_id',
        'cancellation_fee',
        'refund_amount',
        'calculation_snapshot',
        'cancelled_at',
    ];

    protected $casts = [
        'booking_cancellation_id' => 'integer',
        'booking_passenger_id' => 'integer',
        'cancellation_fee' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'calculation_snapshot' => 'array',
        'cancelled_at' => 'datetime',
    ];

    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(BookingCancellation::class, 'booking_cancellation_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(BookingPassenger::class, 'booking_passenger_id');
    }
}
