<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BookingCancellation extends BaseModel
{
    protected $fillable = [
        'booking_id',
        'cancelled_by',
        'status_id',
        'reason',
        'reference',
        'source',
        'requested_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'cancellation_fee',
        'refund_amount',
        'calculation_snapshot',
        'cancelled_at',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'cancelled_by' => 'integer',
        'status_id' => 'integer',
        'approved_by' => 'integer',
        'rejected_by' => 'integer',
        'cancellation_fee' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'calculation_snapshot' => 'array',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function passengers()
    {
        return $this->hasMany(BookingCancellationPassenger::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('created_at');
    }
}
