<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FlightSeat extends BaseModel
{
    protected static function booted(): void
    {
        parent::booted();
        static::observe(\App\Observers\SeatInventoryHistoryObserver::class);
    }

    protected $fillable = [
        'flight_id',
        'aircraft_seat_id',
        'status_id',
    ];

    protected $casts = [
        'flight_id' => 'integer',
        'aircraft_seat_id' => 'integer',
        'status_id' => 'integer',
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function aircraftSeat(): BelongsTo
    {
        return $this->belongsTo(AircraftSeat::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class)->whereNull('released_at');
    }

    public function historicalBookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function seatHold(): HasOne
    {
        return $this->hasOne(SeatHold::class);
    }
}
