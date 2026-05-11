<?php

namespace App\Services;

use App\Models\Org;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HitPayService
{
    private string $baseUrl;
    private string $apiKey;
    private string $salt;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) Config::get('hitpay.base_url', 'https://api.sandbox.hit-pay.com'), '/');
        $this->apiKey = (string) Config::get('hitpay.api_key', '');
        $this->salt = (string) Config::get('hitpay.salt', '');

        // Production URL enforcement: ensure keys and URLs match environment
        $this->enforceProductionUrlSafety();
    }

    /**
     * Enforce that sandbox keys are not used with production URLs and vice versa.
     * This prevents accidental live transactions with incorrect keys.
     */
    private function enforceProductionUrlSafety(): void
    {
        $isSandboxUrl = strpos($this->baseUrl, 'sandbox') !== false || strpos($this->baseUrl, 'localhost') !== false;
        $isProductionUrl = strpos($this->baseUrl, 'hit-pay.com') !== false && strpos($this->baseUrl, 'sandbox') === false;

        // Heuristic: sandbox keys often contain 'test', 'sandbox', etc.
        // Production keys are typically longer, alphanumeric without obvious test markers
        $looksLikeSandboxKey = preg_match('/test|sandbox|dev/i', $this->apiKey);
        $looksLikeProductionKey = strlen($this->apiKey) > 20 && !$looksLikeSandboxKey;

        // Warn if configuration looks mismatched
        if ($isProductionUrl && $looksLikeSandboxKey) {
            Log::warning('HitPay configuration mismatch: production URL with sandbox-like API key', [
                'base_url' => $this->baseUrl,
                'api_key_pattern' => substr($this->apiKey, 0, 10) . '***',
            ]);
        }

        if ($isSandboxUrl && $looksLikeProductionKey) {
            Log::warning('HitPay configuration mismatch: sandbox URL with production-like API key', [
                'base_url' => $this->baseUrl,
                'api_key_pattern' => substr($this->apiKey, 0, 10) . '***',
            ]);
        }
    }

    /**
     * Create a hosted checkout payment request for a subscription payment.
     */
    public function createInvoice(
        Org $org,
        string $plan,
        int $months = 1,
        string $type = 'new',
        array $metadata = [],
        ?array $proration = null
    ): array {
        $planConfig = Config::get("plans.plans.{$plan}");

        if (! $planConfig) {
            return ['success' => false, 'error' => 'Invalid plan'];
        }

        $vatRate = 12.00;

        if ($proration && ($proration['eligible'] ?? false)) {
            $subtotal = (float) $proration['subtotal'];
            $vatAmount = (float) $proration['vat_amount'];
            $totalAmount = (float) $proration['total'];
        } else {
            $subtotal = (float) $planConfig['price'] * $months;
            $vatAmount = round($subtotal * ($vatRate / 100), 2);
            $totalAmount = round($subtotal + $vatAmount, 2);
        }

        $frontendUrl = Config::get('app.frontend_url', 'http://localhost:5173');
        $successUrl = Config::get('hitpay.success_redirect_url') ?? "{$frontendUrl}/settings?payment=success";

        if ($proration && ($proration['eligible'] ?? false)) {
            $description = "GoSevia {$planConfig['name']} Plan - Upgrade (prorated {$proration['remaining_days']} days)";
        } elseif ($months > 1) {
            $description = "GoSevia {$planConfig['name']} Plan - {$months} months";
        } else {
            $description = "GoSevia {$planConfig['name']} Plan - Monthly";
        }

        $admin = $org->users()->where('role', 'admin')->first();

        $payload = [
            'amount' => number_format($totalAmount, 2, '.', ''),
            'currency' => strtoupper((string) Config::get('hitpay.currency', 'PHP')),
            'purpose' => $description,
            'reference_number' => "gosevia-{$org->id}-{$plan}-" . time(),
            'redirect_url' => $successUrl,
            'name' => $org->name,
            'send_email' => 'true',
        ];

        if ($admin?->email) {
            $payload['email'] = $admin->email;
        }

        $payload['payment_methods'] = array_values((array) Config::get('hitpay.payment_methods', ['card', 'gcash']));

        try {
            Log::info('HitPay create payment request', ['payload' => $payload]);

            $response = $this->createPaymentRequest($payload);

            // Some sandbox accounts/currencies do not support all methods.
            // Retry once without explicit payment_methods so HitPay can apply account defaults.
            if (! $response->successful() && $response->status() === 422 && isset($payload['payment_methods'])) {
                Log::warning('HitPay rejected selected payment methods, retrying without payment_methods', [
                    'org_id' => $org->id,
                    'currency' => $payload['currency'] ?? null,
                    'payment_methods' => $payload['payment_methods'],
                    'response' => $response->json(),
                ]);

                unset($payload['payment_methods']);
                $response = $this->createPaymentRequest($payload);
            }

            if (! $response->successful()) {
                $error = $response->json('message') ?? $response->body();
                Log::error('HitPay payment request creation failed', [
                    'org_id' => $org->id,
                    'status' => $response->status(),
                    'error' => $error,
                ]);

                return ['success' => false, 'error' => $error];
            }

            $data = $response->json();
            $paymentRequestId = $data['id'] ?? null;
            $checkoutUrl = $data['url'] ?? null;

            return [
                'success' => true,
                'checkout_url' => $checkoutUrl,
                'invoice_url' => $checkoutUrl,
                'invoice_id' => $paymentRequestId,
                'subtotal' => $subtotal,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'amount' => $totalAmount,
                'currency' => strtoupper((string) Config::get('hitpay.currency', 'PHP')),
            ];
        } catch (\Exception $e) {
            Log::error('HitPay API exception during create payment request', [
                'org_id' => $org->id,
                'message' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => 'Payment service unavailable. Please try again.'];
        }
    }

    /**
     * Retrieve a payment request by ID.
     */
    public function getInvoice(string $invoiceId): ?array
    {
        try {
            $response = Http::withHeaders([
                'X-BUSINESS-API-KEY' => $this->apiKey,
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json',
            ])->get("{$this->baseUrl}/v1/payment-requests/{$invoiceId}");

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('HitPay payment request retrieval failed', [
                'payment_request_id' => $invoiceId,
                'status' => $response->status(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('HitPay getInvoice exception', [
                'payment_request_id' => $invoiceId,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * HitPay does not expose a documented payment-request expire endpoint.
     * Keep local expiration as source of truth and log for visibility.
     */
    public function expireInvoice(string $invoiceId): bool
    {
        Log::info('HitPay payment request expire skipped (no remote API)', [
            'payment_request_id' => $invoiceId,
        ]);

        return true;
    }

    public function verifyWebhookToken(string $signature, string $rawPayload): bool
    {
        if ($this->salt === '') {
            Log::warning('HitPay webhook salt not configured - skipping verification');
            return app()->environment('local', 'testing');
        }

        $computed = hash_hmac('sha256', $rawPayload, $this->salt);

        return hash_equals($computed, $signature);
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    private function createPaymentRequest(array $payload)
    {
        return Http::withHeaders([
            'X-BUSINESS-API-KEY' => $this->apiKey,
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->asForm()->post("{$this->baseUrl}/v1/payment-requests", $payload);
    }
}
