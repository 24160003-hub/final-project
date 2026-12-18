<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StationOwnerBranch extends Model
{
    protected $fillable = ['owner_id', 'branch_name', 'address', 'contact_number', 'latitude', 'longitude'];
    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(StationOwner::class, 'owner_id', 'user_id');
    }
}
