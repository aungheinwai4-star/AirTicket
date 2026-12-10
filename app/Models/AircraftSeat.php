<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AircraftSeat extends BaseModel
{
    protected static function booted(): void
    {
        parent::booted();
        static::observe(\App\Observers\SeatInventoryHistoryObserver::class);
    }

    protected $fillable = [
        'aircraft_id',
        'seat_class_id',
        'seat_number',
        'row_number',
        'seat_column',
        'seat_type_id',
        'is_active',
    ];

    protected $casts = [
        'aircraft_id' => 'integer',
        'seat_class_id' => 'integer',
        'row_number' => 'integer',
        'seat_type_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function seatClass(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'seat_class_id');
    }

    public function seatType(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'seat_type_id');
    }

    public function flightSeats(): HasMany
    {
        return $this->hasMany(FlightSeat::class);
    }
}
