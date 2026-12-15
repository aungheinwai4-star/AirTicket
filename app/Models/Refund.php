<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Refund extends BaseModel
{
    protected $fillable = [
        'payment_id',
        'booking_cancellation_id',
        'status_id',
        'amount',
        'gateway_refund_id',
        'failure_reason',
        'requested_at',
        'processed_at',
    ];

    protected $casts = [
        'payment_id' => 'integer',
        'booking_cancellation_id' => 'integer',
        'status_id' => 'integer',
        'amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function bookingCancellation(): BelongsTo
    {
        return $this->belongsTo(BookingCancellation::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(RefundAttempt::class)->orderBy('attempt_number');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('created_at');
    }
}
