<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatHold extends BaseModel
{
    protected static function booted(): void
    {
        parent::booted();
        static::observe(\App\Observers\SeatInventoryHistoryObserver::class);
    }

    protected $fillable = [
        'flight_seat_id',
        'user_id',
        'booking_passenger_id',
        'fare_id',
        'currency_id',
        'base_fare',
        'tax_amount',
        'service_fee',
        'seat_price',
        'expires_at',
    ];

    protected $casts = [
        'flight_seat_id' => 'integer',
        'user_id' => 'integer',
        'booking_passenger_id' => 'integer',
        'fare_id' => 'integer',
        'currency_id' => 'integer',
        'base_fare' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'seat_price' => 'decimal:2',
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

    public function bookingPassenger(): BelongsTo
    {
        return $this->belongsTo(BookingPassenger::class);
    }

    public function fare(): BelongsTo
    {
        return $this->belongsTo(Fare::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }
}
