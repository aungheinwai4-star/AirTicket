<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundAttempt extends BaseModel
{
    protected $fillable = [
        'refund_id',
        'attempt_number',
        'idempotency_key',
        'gateway_refund_id',
        'status',
        'gateway_status',
        'gateway_response',
        'failure_reason',
        'requested_at',
        'processed_at',
    ];

    protected $casts = [
        'refund_id' => 'integer',
        'attempt_number' => 'integer',
        'gateway_response' => 'array',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }
}
