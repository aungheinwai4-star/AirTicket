<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AddOnRule extends BaseModel
{
    protected $fillable = ['add_on_id', 'promo_fares'];
    protected $casts = ['add_on_id' => 'integer', 'promo_fares' => 'boolean'];

    public function addOn(): BelongsTo { return $this->belongsTo(AddOn::class); }
    public function cabins(): BelongsToMany
    {
        return $this->belongsToMany(MasterDataItem::class, 'add_on_rule_cabins', 'add_on_rule_id', 'seat_class_id');
    }
}
