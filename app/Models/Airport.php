<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Airport extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'status_id',
        'address_id',
        'airport_code',
        'name',
        'latitude',
        'longitude',
        'timezone',
        'description',
    ];

    protected $casts = [
        'status_id' => 'integer',
        'address_id' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function scopeActiveForBooking(Builder $query): Builder
    {
        return $query->whereHas('status', static fn ($status) => $status
            ->where('key', 'active')
            ->whereHas('category', static fn ($category) => $category->where('key', 'status')));
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name;
    }

    public function departingFlights(): HasMany
    {
        return $this->hasMany(Flight::class, 'departure_airport_id');
    }

    public function arrivingFlights(): HasMany
    {
        return $this->hasMany(Flight::class, 'arrival_airport_id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
