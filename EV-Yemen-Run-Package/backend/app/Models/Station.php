<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    protected $table = 'stations';

    protected $primaryKey = 'station_id';

    public $timestamps = false;

    protected $fillable = [
        'station_name',
        'city',
        'address',
        'charger_count',
        'station_image',
        'latitude',
        'longitude',
        'contact_number',
        'opening_time',
        'closing_time',
        'station_status',
        'owner_id',
        'admin_id',
        'review_status',
    ];

    protected $casts = [
        'charger_count' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(StationOwner::class, 'owner_id', 'user_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'admin_id');
    }

    public function chargers(): HasMany
    {
        return $this->hasMany(Charger::class, 'station_id', 'station_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'station_id', 'station_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'station_id', 'station_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StationDocument::class, 'station_id', 'station_id');
    }
}
