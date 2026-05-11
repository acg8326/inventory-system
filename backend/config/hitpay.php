<?php

return [
    'api_key' => env('HITPAY_API_KEY', ''),
    'salt' => env('HITPAY_SALT', ''),

    // Keep base URL without /v1 and append versioned paths in service methods.
    'base_url' => env('HITPAY_API_URL', 'https://api.sandbox.hit-pay.com'),

    'currency' => env('HITPAY_CURRENCY', 'PHP'),

    // Hosted checkout options. Leave empty to let HitPay decide available methods.
    'payment_methods' => array_values(array_filter(array_map('trim', explode(',', env('HITPAY_PAYMENT_METHODS', ''))))),

    'success_redirect_url' => env('HITPAY_SUCCESS_URL', null),
    'failure_redirect_url' => env('HITPAY_FAILURE_URL', null),
];
