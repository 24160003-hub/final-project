<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StationOwner extends Model
{
    protected $table = 'station_owners';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'facility_name',
        'facility_type',
        'city',
        'address',
        'commercial_register',
        'latitude',
        'longitude',
        'facility_image',
        'notification_preferences',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'notification_preferences' => 'array',
    ];

    public function verifiedUser(): BelongsTo
    {
        return $this->belongsTo(VerifiedUser::class, 'user_id', 'user_id');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class, 'owner_id', 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(StationOwnerBranch::class, 'owner_id', 'user_id');
    }
}
