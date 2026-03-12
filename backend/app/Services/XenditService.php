<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Org;

/**
 * XenditService
 * 
 * Handles all interactions with the Xendit payment gateway API.
 * Uses Xendit Invoices for secure hosted payment pages.
 * 
 * Xendit Invoice flow:
 * 1. Create invoice via POST /v2/invoices → returns invoice_url
 * 2. Redirect customer to invoice_url (hosted payment page)
 * 3. Customer pays → Xendit sends webhook to your callback URL
 * 4. Verify webhook via x-callback-token header
 * 
 * @see https://docs.xendit.co/
 */
class XenditService
{
    private string $baseUrl;
    private string $secretKey;
    private string $webhookToken;

    public function __construct()
    {
        $this->baseUrl = Config::get('xendit.base_url', 'https://api.xendit.co');
        $this->secretKey = Config::get('xendit.secret_key', '');
        $this->webhookToken = Config::get('xendit.webhook_verification_token', '');
    }

    /**
     * Create a Xendit Invoice for a subscription payment.
     *
     * @param Org    $org          The organization making the payment
     * @param string $plan         Plan slug (basic|growth)
     * @param int    $months       Number of months to subscribe
     * @param string $type         Payment type: 'new', 'renewal', 'upgrade'
     * @param array  $metadata     Additional metadata to attach
     * @param array|null $proration  Proration data for upgrades (from calculateProration)
     * @return array{success: bool, invoice_url?: string, invoice_id?: string, error?: string}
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

        if (!$planConfig) {
            return ['success' => false, 'error' => 'Invalid plan'];
        }

        $vatRate = 12.00;

        // Use prorated pricing for upgrades, standard pricing otherwise
        if ($proration && $proration['eligible']) {
            $subtotal = $proration['subtotal'];
            $vatAmount = $proration['vat_amount'];
            $totalAmount = $proration['total'];
        } else {
            $subtotal = $planConfig['price'] * $months;
            $vatAmount = round($subtotal * ($vatRate / 100), 2);
            $totalAmount = round($subtotal + $vatAmount, 2);
        }

        $frontendUrl = Config::get('app.frontend_url', 'http://localhost:5173');
        $successUrl = Config::get('xendit.success_redirect_url') ?? "{$frontendUrl}/settings?payment=success";
        $failureUrl = Config::get('xendit.failure_redirect_url') ?? "{$frontendUrl}/settings?payment=failed";

        if ($proration && $proration['eligible']) {
            $description = "GoSevia {$planConfig['name']} Plan - Upgrade (prorated {$proration['remaining_days']} days)";
        } elseif ($months > 1) {
            $description = "GoSevia {$planConfig['name']} Plan - {$months} months";
        } else {
            $description = "GoSevia {$planConfig['name']} Plan - Monthly";
        }

        // Get the admin email for payer_email
        $admin = $org->users()->where('role', 'admin')->first();

        $payload = [
            'external_id' => "gosevia-{$org->id}-{$plan}-" . time(),
            'amount' => $totalAmount,
            'currency' => Config::get('xendit.currency', 'PHP'),
            'description' => $description,
            'invoice_duration' => Config::get('xendit.invoice_duration', 172800),
            'payment_methods' => Config::get('xendit.payment_methods', ['CREDIT_CARD', 'GCASH', 'GRABPAY', 'PAYMAYA']),
            'success_redirect_url' => $successUrl,
            'failure_redirect_url' => $failureUrl,
            'metadata' => array_merge([
                'org_id' => $org->id,
                'org_name' => $org->name,
                'plan' => $plan,
                'months' => $months,
                'type' => $type,
                'subtotal' => $subtotal,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'amount_pesos' => $totalAmount,
            ], $metadata),
            'items' => $proration && $proration['eligible']
                ? [
                    [
                        'name' => "GoSevia {$planConfig['name']} Plan (prorated {$proration['remaining_days']} days)",
                        'quantity' => 1,
                        'price' => $proration['new_plan_cost'],
                    ],
                    [
                        'name' => "Credit from {$proration['current_plan']} plan (unused {$proration['remaining_days']} days)",
                        'quantity' => 1,
                        'price' => -$proration['current_plan_credit'],
                    ],
                    [
                        'name' => "VAT ({$vatRate}%)",
                        'quantity' => 1,
                        'price' => $vatAmount,
                    ],
                ]
                : [
                    [
                        'name' => "GoSevia {$planConfig['name']} Plan",
                        'quantity' => $months,
                        'price' => $planConfig['price'],
                    ],
                    [
                        'name' => "VAT ({$vatRate}%)",
                        'quantity' => 1,
                        'price' => $vatAmount,
                    ],
                ],
        ];

        if ($admin) {
            $payload['payer_email'] = $admin->email;
        }

        if ($admin?->name) {
            $payload['customer'] = [
                'given_names' => $admin->name,
                'email' => $admin->email,
            ];
        }

        try {
            Log::info('Xendit Create Invoice Request', ['payload' => $payload]);
            
            $response = Http::withBasicAuth($this->secretKey, '')
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->post("{$this->baseUrl}/v2/invoices", $payload);

            if ($response->successful()) {

                Log::info('Xendit Create Invoice Response', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);

                $data = $response->json();
                $invoiceUrl = $data['invoice_url'] ?? null;
                $invoiceId = $data['id'] ?? null;

                Log::info('Xendit invoice created', [
                    'org_id' => $org->id,
                    'plan' => $plan,
                    'invoice_id' => $invoiceId,
                    'subtotal' => $subtotal,
                    'vat_amount' => $vatAmount,
                    'total' => $totalAmount,
                ]);

                return [
                    'success' => true,
                    'checkout_url' => $invoiceUrl,
                    'invoice_url' => $invoiceUrl,
                    'invoice_id' => $invoiceId,
                    'subtotal' => $subtotal,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'amount' => $totalAmount,
                    'currency' => 'PHP',
                ];
            }

            $error = $response->json('message') ?? $response->body();
            Log::error('Xendit invoice creation failed', [
                'org_id' => $org->id,
                'status' => $response->status(),
                'error' => $error,
            ]);

            return ['success' => false, 'error' => $error];
        } catch (\Exception $e) {
            Log::error('Xendit API exception', [
                'org_id' => $org->id,
                'message' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => 'Payment service unavailable. Please try again.'];
        }
    }

    /**
     * Retrieve an invoice by ID.
     *
     * @param string $invoiceId
     * @return array|null
     */
    public function getInvoice(string $invoiceId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->secretKey, '')
                ->withHeaders(['Accept' => 'application/json'])
                ->get("{$this->baseUrl}/v2/invoices/{$invoiceId}");

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Xendit invoice retrieval failed', [
                'invoice_id' => $invoiceId,
                'status' => $response->status(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Xendit getInvoice exception', [
                'invoice_id' => $invoiceId,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Expire an invoice manually.
     *
     * @param string $invoiceId
     * @return bool
     */
    public function expireInvoice(string $invoiceId): bool
    {
        try {
            $response = Http::withBasicAuth($this->secretKey, '')
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->post("{$this->baseUrl}/invoices/{$invoiceId}/expire!");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Xendit expireInvoice exception', [
                'invoice_id' => $invoiceId,
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Verify a webhook callback from Xendit.
     *
     * Xendit sends a verification token in the `x-callback-token` header.
     * This token is configured in your Xendit dashboard → Settings → Webhooks.
     *
     * @param string $callbackToken  The x-callback-token header value
     * @return bool
     */
    public function verifyWebhookToken(string $callbackToken): bool
    {
        if (empty($this->webhookToken)) {
            Log::warning('Xendit webhook verification token not configured — skipping verification');
            return app()->environment('local', 'testing');
        }

        return hash_equals($this->webhookToken, $callbackToken);
    }

    /**
     * Check if the Xendit API key is configured.
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        return !empty($this->secretKey);
    }
}
