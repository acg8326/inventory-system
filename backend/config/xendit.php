<?php

/**
 * Xendit Configuration
 * 
 * Xendit is a payment gateway supporting the Philippines market:
 * - Credit/Debit Cards (Visa, Mastercard)
 * - GCash, GrabPay, Maya, ShopeePay
 * - Bank transfers, OTC (7-Eleven, Cebuana, etc.)
 * - Hosted Invoice page (no PCI scope on your side)
 * 
 * @see https://docs.xendit.co/
 */

return [

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    |
    | Your Xendit secret API key. Use test keys for development and live keys
    | for production. Never commit live keys to version control.
    |
    | Test keys start with: xnd_development_
    | Live keys start with: xnd_production_
    |
    */

    'secret_key' => env('XENDIT_SECRET_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Webhook Verification Token
    |--------------------------------------------------------------------------
    |
    | The callback verification token used to verify incoming webhooks.
    | Found in your Xendit dashboard under Settings → Webhooks.
    | Xendit sends this as the `x-callback-token` header.
    |
    */

    'webhook_verification_token' => env('XENDIT_WEBHOOK_VERIFICATION_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */

    'base_url' => 'https://api.xendit.co',

    /*
    |--------------------------------------------------------------------------
    | Invoice Configuration
    |--------------------------------------------------------------------------
    |
    | Default settings for Xendit Invoices (hosted payment pages).
    |
    */

    // Payment methods available on the invoice page
    'payment_methods' => [
        'CREDIT_CARD',
        'GCASH',
        'GRABPAY',
        'PAYMAYA',
    ],

    'currency' => 'PHP',

    // Invoice expiry duration in seconds (48 hours default)
    'invoice_duration' => 172800,

    /*
    |--------------------------------------------------------------------------
    | Redirect URLs
    |--------------------------------------------------------------------------
    |
    | Where to redirect after payment success or failure.
    |
    */

    'success_redirect_url' => env('XENDIT_SUCCESS_URL', null),  // Falls back to FRONTEND_URL/settings?payment=success
    'failure_redirect_url' => env('XENDIT_FAILURE_URL', null),   // Falls back to FRONTEND_URL/settings?payment=failed

];
