<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AddOn extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'airline_id',
        'add_on_type_id',
        'currency_id',
        'status_id',
        'name',
        'code',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'airline_id' => 'integer',
        'add_on_type_id' => 'integer',
        'currency_id' => 'integer',
        'status_id' => 'integer',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'add_on_type_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'currency_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function bookingAddOns(): HasMany
    {
        return $this->hasMany(BookingAddOn::class);
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(AddOnPriceRule::class);
    }

    public function availabilityRule(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AddOnRule::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AddOnHistory::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
