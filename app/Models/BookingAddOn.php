<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingAddOn extends BaseModel
{
    protected $fillable = [
        'booking_passenger_id',
        'add_on_id',
        'currency_id',
        'status_id',
        'quantity',
        'unit_price',
        'total_price',
    ];

    protected $casts = [
        'booking_passenger_id' => 'integer',
        'add_on_id' => 'integer',
        'currency_id' => 'integer',
        'status_id' => 'integer',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(BookingPassenger::class, 'booking_passenger_id');
    }

    public function addOn(): BelongsTo
    {
        return $this->belongsTo(AddOn::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }
}
