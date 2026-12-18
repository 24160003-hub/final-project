<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $primaryKey = 'booking_id';

    public $timestamps = false;

    protected $fillable = [
        'booking_date',
        'booking_status',
        'receipt_date',
        'customer_id',
        'car_id',
        'dealer_id',
        'deposit_amount',
        'deposit_original_amount',
        'deposit_original_currency',
        'exchange_rate_id',
        'booking_request_key',
        'created_at',
        'updated_at',
        'cancelled_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'receipt_date' => 'date',
        'deposit_amount' => 'decimal:2',
        'deposit_original_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'user_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id', 'car_id');
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(CarDealer::class, 'dealer_id', 'user_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'booking_id', 'booking_id');
    }
}
