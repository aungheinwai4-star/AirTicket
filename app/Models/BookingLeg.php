<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingLeg extends BaseModel
{
    protected $fillable = [
        'booking_id',
        'flight_id',
        'direction',
        'sequence',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'flight_id' => 'integer',
        'sequence' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function fares(): HasMany
    {
        return $this->hasMany(BookingLegFare::class);
    }
}
