<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Showroom extends Model
{
    protected $table = 'showrooms';

    protected $primaryKey = 'showroom_id';

    public $timestamps = false;

    protected $fillable = [
        'showroom_name',
        'showroom_location',
        'commercial_registration_number',
        'showroom_address',
        'user_id',
        'showroom_phone', 'license_number', 'latitude', 'longitude', 'image_path',
        'is_available',
    ];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'is_available' => 'boolean'];

    public function documents(): HasMany
    {
        return $this->hasMany(ShowroomDocument::class, 'showroom_id', 'showroom_id');
    }

    public function carDealer(): BelongsTo
    {
        return $this->belongsTo(
            CarDealer::class,
            'user_id',
            'user_id'
        );
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'showroom_id', 'showroom_id');
    }
}
