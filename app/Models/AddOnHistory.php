<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AddOnHistory extends BaseModel
{
    protected $fillable = ['add_on_id', 'add_on_name', 'user_id', 'action'];
    protected $casts = ['add_on_id' => 'integer', 'user_id' => 'integer'];

    public function addOn(): BelongsTo { return $this->belongsTo(AddOn::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
