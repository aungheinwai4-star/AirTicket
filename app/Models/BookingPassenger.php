<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingPassenger extends BaseModel
{
    protected $fillable = [
        'booking_id',
        'gender_id',
        'first_name',
        'last_name',
        'date_of_birth',
        'passport_number',
        'nationality',
        'phone',
        'email',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'gender_id' => 'integer',
        'date_of_birth' => 'date',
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
}
