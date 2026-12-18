<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends Model
{
    protected $table = 'favorites';

    protected $primaryKey = 'favorite_id';

    public $timestamps = false;

    protected $appends = ['id', 'favoritable_type', 'favoritable_id', 'item'];

    protected $fillable = [
        'favorite_type',
        'date_added',
        'customer_id',
        'car_id',
        'station_id',
    ];

    protected $casts = [
        'date_added' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            Customer::class,
            'customer_id',
            'user_id'
        );
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(
            Car::class,
            'car_id',
            'car_id'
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

    public function getIdAttribute(): int
    {
        return (int) $this->favorite_id;
    }

    public function getFavoritableTypeAttribute(): ?string
    {
        return $this->favorite_type;
    }

    public function getFavoritableIdAttribute(): ?int
    {
        $id = $this->car_id ?? $this->station_id;

        return $id === null ? null : (int) $id;
    }

    public function getItemAttribute(): mixed
    {
        return $this->car_id !== null ? $this->car : $this->station;
    }
}
