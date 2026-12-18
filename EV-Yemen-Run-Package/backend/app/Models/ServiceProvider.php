<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceProvider extends Model
{
    protected $table = 'service_providers';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'service_provider_status',
        'service_type',
        'provider_subtype',
        'is_available',
        'notification_preferences',
        'settings_initialized',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'notification_preferences' => 'array',
        'settings_initialized' => 'boolean',
    ];

    public function verifiedUser(): BelongsTo
    {
        return $this->belongsTo(VerifiedUser::class, 'user_id', 'user_id');
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'user_id', 'user_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'service_provider_id', 'user_id');
    }
}
