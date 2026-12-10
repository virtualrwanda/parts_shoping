<?php

return [
    'enabled' => (bool) env('PAWAPAY_ENABLED', false),
    'base_url' => env('PAWAPAY_BASE_URL', 'https://api.sandbox.pawapay.io'),
    'api_token' => env('PAWAPAY_API_TOKEN'),
    'provider' => 'MTN_MOMO_RWA',
];
