<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarDealer extends Model
{
    protected $table = 'car_dealers';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'notification_preferences',
        'is_available',
    ];

    protected $casts = [
        'notification_preferences' => 'array',
        'is_available' => 'boolean',
    ];

    public function verifiedUser(): BelongsTo
    {
        return $this->belongsTo(VerifiedUser::class, 'user_id', 'user_id');
    }

    public function showrooms(): HasMany
    {
        return $this->hasMany(Showroom::class, 'user_id', 'user_id');
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'dealer_id', 'user_id');
    }

    public function chatRooms(): HasMany
    {
        return $this->hasMany(ChatRoom::class, 'dealer_id', 'user_id');
    }
}
