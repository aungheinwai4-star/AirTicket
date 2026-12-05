<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatHold extends BaseModel
{
    protected $fillable = [
        'flight_seat_id',
        'user_id',
        'expires_at',
    ];

    protected $casts = [
        'flight_seat_id' => 'integer',
        'user_id' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function flightSeat(): BelongsTo
    {
        return $this->belongsTo(FlightSeat::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
