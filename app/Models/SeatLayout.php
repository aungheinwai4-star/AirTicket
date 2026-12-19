<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeatLayout extends BaseModel
{
    protected $fillable = ['aircraft_id', 'layout_name', 'total_seats', 'cabins', 'status'];

    protected $casts = ['aircraft_id' => 'integer', 'total_seats' => 'integer', 'cabins' => 'array'];

    public function aircraft(): BelongsTo { return $this->belongsTo(Aircraft::class); }
    public function seatMap(): HasOne { return $this->hasOne(SeatLayoutMap::class); }
    public function cabinAssignments(): HasMany { return $this->hasMany(SeatLayoutCabin::class); }
    public function history(): HasMany { return $this->hasMany(SeatManagementHistory::class); }
}
