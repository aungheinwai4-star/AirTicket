<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends BaseModel
{
    protected $hidden = ['guest_access_token'];

    protected $fillable = [
        'user_id',
        'guest_access_token',
        'flight_id',
        'status_id',
        'currency_id',
        'booking_reference',
        'pnr',
        'total_amount',
        'contact_email',
        'contact_phone_country_code',
        'contact_phone',
        'contact_updates',
        'marketing_opt_in',
        'has_no_mobile',
        'booked_at',
        'cancelled_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'flight_id' => 'integer',
        'status_id' => 'integer',
        'currency_id' => 'integer',
        'total_amount' => 'decimal:2',
        'marketing_opt_in' => 'boolean',
        'has_no_mobile' => 'boolean',
        'booked_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function legs(): HasMany
    {
        return $this->hasMany(BookingLeg::class)
            ->orderBy('direction')
            ->orderBy('sequence');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(BookingCancellation::class);
    }
}
