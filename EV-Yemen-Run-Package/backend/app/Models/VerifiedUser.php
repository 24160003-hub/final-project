<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VerifiedUser extends Model
{
    protected $table = 'verified_users';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'request_status',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'user_id', 'user_id');
    }

    public function stationOwner(): HasOne
    {
        return $this->hasOne(StationOwner::class, 'user_id', 'user_id');
    }

    public function serviceProvider(): HasOne
    {
        return $this->hasOne(ServiceProvider::class, 'user_id', 'user_id');
    }

    public function carDealer(): HasOne
    {
        return $this->hasOne(CarDealer::class, 'user_id', 'user_id');
    }
}
