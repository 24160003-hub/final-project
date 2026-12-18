<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarImage extends Model
{
    protected $table = 'car_images';
    protected $primaryKey = 'car_image_id';
    public $timestamps = false;
    protected $fillable = ['car_id', 'image_path', 'original_name', 'sort_order'];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id', 'car_id');
    }
}
