<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Flight extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'airline_id',
        'aircraft_id',
        'departure_airport_id',
        'arrival_airport_id',
        'status_id',
        'flight_number',
        'departure_datetime',
        'arrival_datetime',
    ];

    protected $casts = [
        'airline_id' => 'integer',
        'aircraft_id' => 'integer',
        'departure_airport_id' => 'integer',
        'arrival_airport_id' => 'integer',
        'status_id' => 'integer',
        'departure_datetime' => 'datetime',
        'arrival_datetime' => 'datetime',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function flightSeats(): HasMany
    {
        return $this->hasMany(FlightSeat::class);
    }

    public function fares(): HasMany
    {
        return $this->hasMany(Fare::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingLegs(): HasMany
    {
        return $this->hasMany(BookingLeg::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
