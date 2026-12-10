<?php

return [
    'enabled' => (bool) env('MOMO_ENABLED', false),
    'base_url' => env('MOMO_BASE_URL', 'https://sandbox.momodeveloper.mtn.com'),
    'environment' => env('MOMO_ENVIRONMENT', 'sandbox'),
    'currency' => env('MOMO_CURRENCY', 'EUR'),
    'api_user' => env('MOMO_API_USER'),
    'api_key' => env('MOMO_API_KEY'),
    'subscription_key' => env('MOMO_SUBSCRIPTION_KEY'),
];
