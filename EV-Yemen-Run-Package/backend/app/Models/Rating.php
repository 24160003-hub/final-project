<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    protected $table = 'ratings';

    protected $primaryKey = 'rating_id';

    public $timestamps = false;

    protected $fillable = [
        'rating_type',
        'number_of_stars',
        'rating_date',
        'comment',
        'customer_id',
        'reviewer_user_id',
        'car_id',
        'service_provider_id',
        'station_id',
        'owner_reply',
        'replied_at',
    ];

    protected $casts = [
        'rating_date' => 'date',
        'number_of_stars' => 'integer',
        'replied_at' => 'datetime',
    ];

    public function scopePlatform(Builder $query): Builder
    {
        return $query->whereRaw(
            'LOWER(TRIM(rating_type)) IN (?, ?)',
            ['platform', 'منصة']
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            Customer::class,
            'customer_id',
            'user_id'
        );
    }

    public function reviewerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id', 'id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(
            Car::class,
            'car_id',
            'car_id'
        );
    }

    public function serviceProvider(): BelongsTo
    {
        return $this->belongsTo(
            ServiceProvider::class,
            'service_provider_id',
            'user_id'
        );
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(
            Station::class,
            'station_id',
            'station_id'
        );
    }
}
