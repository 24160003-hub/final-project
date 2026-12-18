<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $table = 'payments';

    protected $primaryKey = 'payment_id';

    public $timestamps = false;

    protected $fillable = [
        'paid_amount',
        'payment_status',
        'payment_method',
        'payment_date',
        'booking_id',
        'customer_id', 'dealer_id', 'reference_number', 'verified_at',
        'commission_amount', 'dealer_amount', 'cancelled_at',
        'original_amount', 'original_currency', 'exchange_rate_id',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'verified_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'commission_amount' => 'decimal:2',
        'dealer_amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(
            Booking::class,
            'booking_id',
            'booking_id'
        );
    }

    public function verification(): HasOne
    {
        return $this->hasOne(BookingPaymentOtp::class, 'payment_id', 'payment_id');
    }
}
