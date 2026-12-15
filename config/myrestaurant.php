<?php

return [
    'currency_symbol' => env('CURRENCY_SYMBOL', '₹'),

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        // In local/demo environments the OTP is flashed on screen so the flow can be tested without an SMS gateway.
        'show_otp_on_screen' => env('OTP_SHOW_ON_SCREEN', false) && env('APP_ENV') !== 'production',
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 5,
        'max_attempts' => 5,
    ],

    // Minutes a password re-confirmation unlocks Earnings & Reports.
    'finance_confirm_minutes' => (int) env('FINANCE_CONFIRM_MINUTES', 15),

    'images' => [
        'max_kb' => 4096,
        'mimes' => 'jpg,jpeg,png,webp',
    ],
];
