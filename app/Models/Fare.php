<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fare extends BaseModel
{
    protected $fillable = [
        'flight_id',
        'seat_class_id',
        'currency_id',
        'base_fare',
        'tax_amount',
        'service_fee',
        'total_fare',
        'is_active',
        'is_promotional',
        'cabin_baggage_kg',
        'checked_baggage_kg',
    ];

    protected $casts = [
        'flight_id' => 'integer',
        'seat_class_id' => 'integer',
        'currency_id' => 'integer',
        'base_fare' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'total_fare' => 'decimal:2',
        'is_active' => 'boolean',
        'is_promotional' => 'boolean',
        'cabin_baggage_kg' => 'decimal:2',
        'checked_baggage_kg' => 'decimal:2',
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function seatClass(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'seat_class_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }
}
