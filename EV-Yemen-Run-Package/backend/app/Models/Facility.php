<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    protected $table = 'facilities';

    protected $primaryKey = 'facility_id';

    public $timestamps = false;

    protected $fillable = [
        'facility_name',
        'facility_city',
        'facility_address',
        'facility_location',
        'business_category',
        'commercial_registration_number',
        'facility_phone',
        'license_number',
        'facility_image_path',
        'is_available',
        'review_status',
        'user_id',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function serviceProvider(): BelongsTo
    {
        return $this->belongsTo(
            ServiceProvider::class,
            'user_id',
            'user_id'
        );
    }

    public function documents(): HasMany
    {
        return $this->hasMany(
            FacilityDocument::class,
            'facility_id',
            'facility_id'
        );
    }
}
