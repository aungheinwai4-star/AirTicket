<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingSeat extends BaseModel
{
    protected $fillable = [
        'booking_passenger_id',
        'flight_seat_id',
        'fare_id',
        'currency_id',
        'base_fare',
        'tax_amount',
        'service_fee',
        'seat_price',
        'released_at',
    ];

    protected $casts = [
        'booking_passenger_id' => 'integer',
        'flight_seat_id' => 'integer',
        'fare_id' => 'integer',
        'currency_id' => 'integer',
        'base_fare' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'seat_price' => 'decimal:2',
        'released_at' => 'datetime',
    ];

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(BookingPassenger::class, 'booking_passenger_id');
    }

    public function flightSeat(): BelongsTo
    {
        return $this->belongsTo(FlightSeat::class);
    }

    public function fare(): BelongsTo
    {
        return $this->belongsTo(Fare::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }
}
