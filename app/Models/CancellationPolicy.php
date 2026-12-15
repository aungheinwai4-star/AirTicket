<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationPolicy extends BaseModel
{
    protected $fillable = [
        'airline_id',
        'fare_id',
        'seat_class_id',
        'currency_id',
        'minimum_hours_before_departure',
        'refundable_base_fare',
        'refundable_taxes',
        'refundable_service_fees',
        'refundable_seat_fees',
        'refundable_add_ons',
        'airline_initiated_full_refund',
        'fee_type',
        'fee_amount',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    protected $casts = [
        'airline_id' => 'integer',
        'fare_id' => 'integer',
        'seat_class_id' => 'integer',
        'currency_id' => 'integer',
        'minimum_hours_before_departure' => 'integer',
        'refundable_base_fare' => 'boolean',
        'refundable_taxes' => 'boolean',
        'refundable_service_fees' => 'boolean',
        'refundable_seat_fees' => 'boolean',
        'refundable_add_ons' => 'boolean',
        'airline_initiated_full_refund' => 'boolean',
        'fee_amount' => 'decimal:2',
        'effective_from' => 'datetime',
        'effective_until' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function fare(): BelongsTo
    {
        return $this->belongsTo(Fare::class);
    }

    public function seatClass(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'seat_class_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }
}
