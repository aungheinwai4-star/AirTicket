<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingLegFare extends BaseModel
{
    protected $fillable = [
        'booking_leg_id',
        'booking_passenger_id',
        'fare_id',
        'currency_id',
        'base_fare',
        'tax_amount',
        'service_fee',
        'total_fare',
    ];

    protected $casts = [
        'booking_leg_id' => 'integer',
        'booking_passenger_id' => 'integer',
        'fare_id' => 'integer',
        'currency_id' => 'integer',
        'base_fare' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'total_fare' => 'decimal:2',
    ];

    public function bookingLeg(): BelongsTo
    {
        return $this->belongsTo(BookingLeg::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(BookingPassenger::class, 'booking_passenger_id');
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
