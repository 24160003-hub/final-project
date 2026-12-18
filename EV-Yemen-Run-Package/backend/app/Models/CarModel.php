<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModel extends Model
{
    protected $table = 'models';

    protected $primaryKey = 'model_id';

    public $timestamps = false;

    protected $fillable = [
        'model_name',
        'manufacturer_id',
        'manufacturing_year',
        'battery_capacity',
        'range_km',
        'charger_type',
    ];

    protected $casts = [
        'manufacturing_year' => 'integer',
        'battery_capacity' => 'decimal:2',
        'range_km' => 'integer',
    ];

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id', 'manufacturer_id');
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'model_id', 'model_id');
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(
            Customer::class,
            'customer_cars',
            'model_id',
            'customer_id',
            'model_id',
            'user_id'
        );
    }
}
