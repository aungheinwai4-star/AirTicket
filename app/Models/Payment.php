<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends BaseModel
{
    protected $fillable = [
        'booking_id',
        'payment_method_id',
        'payment_status_id',
        'currency_id',
        'transaction_reference',
        'gateway_name',
        'gateway_transaction_id',
        'failure_reason',
        'amount',
        'paid_at',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'payment_method_id' => 'integer',
        'payment_status_id' => 'integer',
        'currency_id' => 'integer',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_method_id');
    }

    public function getDisplayMethodAttribute(): string
    {
        if (strtolower((string) $this->gateway_name) === 'stripe') {
            return 'Stripe';
        }

        return $this->paymentMethod?->label ?: $this->paymentMethod?->value ?: '—';
    }

    public function paymentStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_status_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
