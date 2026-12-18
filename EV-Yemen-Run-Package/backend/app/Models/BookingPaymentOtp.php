<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingPaymentOtp extends Model
{
    protected $table = 'booking_payment_otps';
    protected $primaryKey = 'verification_id';
    protected $guarded = ['verification_id'];
    protected $hidden = ['otp_hash'];
    protected $casts = ['expires_at'=>'datetime','last_sent_at'=>'datetime','verified_at'=>'datetime','failed_at'=>'datetime'];
}
