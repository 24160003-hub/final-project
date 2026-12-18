<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'current_model_id' => 'integer',
    ];

    protected $fillable = [
        'user_id',
        'current_location',
        'current_model_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function carModels(): BelongsToMany
    {
        return $this->belongsToMany(
            CarModel::class,
            'customer_cars',
            'customer_id',
            'model_id',
            'user_id',
            'model_id'
        );
    }

    public function currentModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'current_model_id', 'model_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'customer_id', 'user_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'customer_id', 'user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id', 'user_id');
    }

    public function chatRooms(): HasMany
    {
        return $this->hasMany(ChatRoom::class, 'customer_id', 'user_id');
    }
}
