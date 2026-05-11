<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentAuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * PaymentAuditService
 *
 * Centralized audit logging for payment events with deduplication,
 * clock skew detection, and comprehensive error tracking.
 */
class PaymentAuditService
{
    /**
     * Time window (seconds) for duplicate webhook detection.
     */
    private const DUPLICATE_WINDOW_SECONDS = 10;

    /**
     * Log a payment event with context.
     * 
     * @param Payment $payment
     * @param string $eventType
     * @param array $data
     * @return PaymentAuditLog
     */
    public static function log(Payment $payment, string $eventType, array $data = []): PaymentAuditLog
    {
        return PaymentAuditLog::logEvent($payment, $eventType, $data);
    }

    /**
     * Log a webhook event with full context (request, HitPay data, etc).
     * 
     * @param Payment|null $payment Optional payment record
     * @param Request $request
     * @param string $eventType
     * @param array $hitpayData HitPay payload
     * @param array $context Additional context
     * @return PaymentAuditLog
     */
    public static function logWebhook(
        ?Payment $payment,
        Request $request,
        string $eventType,
        array $hitpayData,
        array $context = []
    ): PaymentAuditLog {
        $orgId = $payment?->org_id ?? ($context['org_id'] ?? null);
        $paymentId = $payment?->id ?? ($context['payment_id'] ?? null);

        // Extract HitPay context
        $hitpayRequestId = $request->header('Hitpay-Request-Id') ?? $request->header('X-Request-Id');
        $hitpayRetryCount = (int) ($request->header('Hitpay-Retry-Count') ?? 0);
        $hitpayTimestamp = $hitpayData['timestamp'] ?? $hitpayData['created_at'] ?? null;
        $hitpayPaymentId = $hitpayData['id'] ?? $hitpayData['payment_request_id'] ?? null;

        // Clock skew detection
        $ourTimestamp = now();
        $clockSkewMs = null;
        if ($hitpayTimestamp) {
            try {
                $hitpayTs = Carbon::parse($hitpayTimestamp);
                $clockSkewMs = $ourTimestamp->diffInMilliseconds($hitpayTs);
            } catch (\Exception $e) {
                // Ignore parse errors
            }
        }

        // Deduplication check (same HitPay request ID within window)
        $isDuplicate = false;
        $deduplicationLatencyMs = null;
        if ($hitpayRequestId && $hitpayPaymentId) {
            $existing = PaymentAuditLog::where('hitpay_request_id', $hitpayRequestId)
                ->where('hitpay_payment_id', $hitpayPaymentId)
                ->where('created_at', '>=', now()->subSeconds(static::DUPLICATE_WINDOW_SECONDS))
                ->orderBy('created_at', 'asc')
                ->first();

            if ($existing) {
                $isDuplicate = true;
                $deduplicationLatencyMs = (int) $ourTimestamp->diffInMilliseconds($existing->created_at);
            }
        }

        $parsedHitpayTimestamp = null;
        if ($hitpayTimestamp) {
            try {
                $parsedHitpayTimestamp = Carbon::parse($hitpayTimestamp);
            } catch (\Exception $e) {
                $parsedHitpayTimestamp = null;
            }
        }

        $data = [
            'payment_id' => $paymentId,
            'org_id' => $orgId,
            'event_type' => $eventType,
            'actor' => 'hitpay_webhook',
            'http_method' => $request->method(),
            'http_status' => null,
            'client_ip' => $request->ip(),
            'request_payload' => json_encode($request->all(), JSON_UNESCAPED_SLASHES),
            'hitpay_response' => json_encode($hitpayData, JSON_UNESCAPED_SLASHES),
            'hitpay_payment_id' => $hitpayPaymentId,
            'hitpay_request_id' => $hitpayRequestId,
            'hitpay_retry_count' => $hitpayRetryCount,
            'hitpay_timestamp' => $parsedHitpayTimestamp,
            'our_timestamp' => $ourTimestamp,
            'clock_skew_ms' => $clockSkewMs,
            'is_duplicate' => $isDuplicate,
            'deduplication_latency_ms' => $deduplicationLatencyMs,
        ];

        // Merge additional context
        return PaymentAuditLog::create(array_merge($data, $context));
    }

    /**
     * Log a signature verification result.
     * 
     * @param Payment|null $payment
     * @param Request $request
     * @param bool $isValid
     * @param string $signatureProvided
     * @param string $signatureComputed
     * @param array|null $hitpayData
     * @return PaymentAuditLog
     */
    public static function logSignatureVerification(
        ?Payment $payment,
        Request $request,
        bool $isValid,
        string $signatureProvided = '',
        string $signatureComputed = '',
        ?array $hitpayData = null
    ): PaymentAuditLog {
        $data = [
            'payment_id' => $payment?->id,
            'org_id' => $payment?->org_id,
            'event_type' => 'signature_verified',
            'actor' => 'system',
            'http_method' => $request->method(),
            'client_ip' => $request->ip(),
            'signature_valid' => $isValid,
            'signature_provided' => $signatureProvided ? substr($signatureProvided, 0, 255) : null,
            'signature_computed' => $signatureComputed ? substr($signatureComputed, 0, 255) : null,
            'our_timestamp' => now(),
        ];

        if ($hitpayData) {
            $data['hitpay_payment_id'] = $hitpayData['id'] ?? null;
            $data['hitpay_response'] = json_encode($hitpayData, JSON_UNESCAPED_SLASHES);
        }

        if (!$isValid) {
            $data['error_code'] = 'SIGNATURE_MISMATCH';
            $data['error_message'] = 'Webhook signature verification failed';
        }

        return PaymentAuditLog::create($data);
    }

    /**
     * Log an amount mismatch (expected vs. received).
     * 
     * @param Payment $payment
     * @param float $expected
     * @param float $received
     * @param array $context
     * @return PaymentAuditLog
     */
    public static function logAmountMismatch(
        Payment $payment,
        float $expected,
        float $received,
        array $context = []
    ): PaymentAuditLog {
        return PaymentAuditLog::create(array_merge([
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'event_type' => 'webhook_processed',
            'actor' => 'system',
            'amount_expected' => $expected,
            'amount_received' => $received,
            'amount_mismatch' => true,
            'error_code' => 'AMOUNT_MISMATCH',
            'error_message' => "Expected ₱{$expected}, received ₱{$received}",
            'our_timestamp' => now(),
        ], $context));
    }

    /**
     * Log an error that occurred during payment processing.
     * 
     * @param Payment $payment
     * @param string $eventType
     * @param \Exception $exception
     * @param array $context
     * @return PaymentAuditLog
     */
    public static function logError(
        Payment $payment,
        string $eventType,
        \Exception $exception,
        array $context = []
    ): PaymentAuditLog {
        return PaymentAuditLog::create(array_merge([
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'event_type' => $eventType,
            'actor' => 'system',
            'error_code' => class_basename($exception),
            'error_message' => $exception->getMessage(),
            'stack_trace' => $exception->getTraceAsString(),
            'our_timestamp' => now(),
        ], $context));
    }

    /**
     * Log an API endpoint call (checkout, verify-payment, etc).
     * 
     * @param Payment $payment
     * @param Request $request
     * @param int $statusCode
     * @param string $eventType
     * @param int|null $latencyMs
     * @return PaymentAuditLog
     */
    public static function logApiCall(
        Payment $payment,
        Request $request,
        int $statusCode,
        string $eventType,
        ?int $latencyMs = null
    ): PaymentAuditLog {
        return PaymentAuditLog::create([
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'event_type' => $eventType,
            'actor' => auth()->check() ? 'user_verify' : 'system',
            'http_method' => $request->method(),
            'http_status' => $statusCode,
            'client_ip' => $request->ip(),
            'request_payload' => null, // Don't log query params/body for privacy on user endpoints
            'response_payload' => null,
            'latency_ms' => $latencyMs,
            'our_timestamp' => now(),
        ]);
    }

    /**
     * Log a manual investigation note (for support/admin).
     * 
     * @param Payment $payment
     * @param string $note
     * @param string|null $adminEmail
     * @return PaymentAuditLog
     */
    public static function logManualNote(
        Payment $payment,
        string $note,
        ?string $adminEmail = null
    ): PaymentAuditLog {
        return PaymentAuditLog::create([
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'event_type' => 'manual_investigation',
            'actor' => 'admin',
            'notes' => $note,
            'our_timestamp' => now(),
        ]);
    }

    /**
     * Check if a webhook appears to be a duplicate.
     * 
     * @param string $hitpayRequestId
     * @param string $hitpayPaymentId
     * @return bool
     */
    public static function isDuplicateWebhook(string $hitpayRequestId, string $hitpayPaymentId): bool
    {
        return PaymentAuditLog::where('hitpay_request_id', $hitpayRequestId)
            ->where('hitpay_payment_id', $hitpayPaymentId)
            ->where('created_at', '>=', now()->subSeconds(static::DUPLICATE_WINDOW_SECONDS))
            ->exists();
    }

    /**
     * Get audit trail for payment investigation.
     * 
     * @param Payment $payment
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getAuditTrail(Payment $payment)
    {
        return $payment->auditLogs()->orderBy('created_at')->get();
    }
}
