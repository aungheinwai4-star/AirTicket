<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AddOnPriceRule extends BaseModel
{
    protected $fillable = ['add_on_id', 'airline_id', 'price', 'effective_from', 'effective_to', 'status_id'];

    protected $casts = ['add_on_id' => 'integer', 'airline_id' => 'integer', 'status_id' => 'integer', 'price' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date'];

    public function addOn(): BelongsTo { return $this->belongsTo(AddOn::class); }
    public function airline(): BelongsTo { return $this->belongsTo(Airline::class); }
    public function status(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'status_id'); }
}
