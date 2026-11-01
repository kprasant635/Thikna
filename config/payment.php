<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Driver
    |--------------------------------------------------------------------------
    |
    | "simulation" lets the Pay button activate accounts without collecting
    | money and is refused in production. "razorpay" takes real payments.
    | Any other value leaves accounts unable to activate.
    |
    */
    'default' => env('PAYMENT_DRIVER', 'none'),

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],
];
