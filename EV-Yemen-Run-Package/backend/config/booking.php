<?php

return [
    'deposit_percent' => (float) env('CAR_BOOKING_DEPOSIT_PERCENT', 10),
    'currency' => env('DEMO_WALLET_CURRENCY', 'USD'),
    'otp_minutes' => 5,
    'otp_max_attempts' => 5,
    'otp_resend_seconds' => 60,
    'otp_max_resends' => 3,
    'reservation_minutes' => 5,
    'platform_commission_percent' => (float) env('CAR_PLATFORM_COMMISSION_PERCENT', 1.5),
    'demo_topup_enabled' => (bool) env('DEMO_WALLET_TOPUP_ENABLED', false),
    'demo_topup_max' => (float) env('DEMO_WALLET_TOPUP_MAX', 1000),
    'demo_topup_lifetime_max' => (float) env('DEMO_WALLET_TOPUP_LIFETIME_MAX', 5000),
];
