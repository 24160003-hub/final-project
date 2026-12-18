<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    protected $table = 'cars';

    protected $primaryKey = 'car_id';

    public $timestamps = false;

    protected $fillable = [
        'model_id',
        'price',
        'price_currency',
        'car_status',
        'description',
        'dealer_id',
        'showroom_id',
        'review_status',
        'condition',
        'mileage_km',
        'rejection_reason',
        'reviewed_at',
        'submitted_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id', 'model_id');
    }

    public function carDealer(): BelongsTo
    {
        return $this->belongsTo(CarDealer::class, 'dealer_id', 'user_id');
    }

    public function showroom(): BelongsTo
    {
        return $this->belongsTo(Showroom::class, 'showroom_id', 'showroom_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'car_id', 'car_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'car_id', 'car_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'car_id', 'car_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class, 'car_id', 'car_id')->orderBy('sort_order');
    }
}
