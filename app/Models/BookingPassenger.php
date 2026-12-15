<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingPassenger extends BaseModel
{
    protected $fillable = [
        'booking_id',
        'gender_id',
        'title',
        'has_no_given_name',
        'passenger_type',
        'first_name',
        'last_name',
        'date_of_birth',
        'passport_number',
        'passport_issue_place',
        'passport_expiry',
        'nationality',
        'phone',
        'email',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'gender_id' => 'integer',
        'has_no_given_name' => 'boolean',
        'date_of_birth' => 'date',
        'passport_expiry' => 'date',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function gender(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'gender_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function bookingAddOns(): HasMany
    {
        return $this->hasMany(BookingAddOn::class);
    }

    public function bookingLegFares(): HasMany
    {
        return $this->hasMany(BookingLegFare::class);
    }

    public function seatHolds(): HasMany
    {
        return $this->hasMany(SeatHold::class);
    }

    public function cancellationRecords(): HasMany
    {
        return $this->hasMany(BookingCancellationPassenger::class);
    }
}
