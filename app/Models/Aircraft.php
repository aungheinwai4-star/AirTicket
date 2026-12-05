<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aircraft extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'airline_id',
        'status_id',
        'aircraft_code',
        'model',
        'manufacturer',
        'description',
    ];

    protected $casts = [
        'airline_id' => 'integer',
        'status_id' => 'integer',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(AircraftSeat::class);
    }

    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
