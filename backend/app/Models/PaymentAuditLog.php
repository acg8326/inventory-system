<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAuditLog extends Model
{
    protected $table = 'payment_audit_logs';

    protected $fillable = [
        'payment_id',
        'org_id',
        'event_type',
        'actor',
        'user_id',
        'http_method',
        'http_status',
        'client_ip',
        'request_payload',
        'response_payload',
        'hitpay_response',
        'hitpay_payment_id',
        'hitpay_request_id',
        'hitpay_retry_count',
        'hitpay_timestamp',
        'our_timestamp',
        'clock_skew_ms',
        'amount_expected',
        'amount_received',
        'amount_mismatch',
        'payment_method_requested',
        'payment_method_received',
        'signature_valid',
        'signature_provided',
        'signature_computed',
        'is_duplicate',
        'deduplication_latency_ms',
        'latency_ms',
        'error_code',
        'error_message',
        'stack_trace',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_expected' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'amount_mismatch' => 'boolean',
            'signature_valid' => 'boolean',
            'is_duplicate' => 'boolean',
            'hitpay_timestamp' => 'datetime',
            'our_timestamp' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function org()
    {
        return $this->belongsTo(Org::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForPayment($query, int $paymentId)
    {
        return $query->where('payment_id', $paymentId)->orderBy('created_at');
    }

    public function scopeForOrg($query, int $orgId)
    {
        return $query->where('org_id', $orgId)->orderBy('created_at', 'desc');
    }

    public function scopeByEventType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeWithIssues($query)
    {
        return $query->where(function ($q) {
            $q->where('signature_valid', false)
              ->orWhere('amount_mismatch', true)
              ->orWhere('is_duplicate', true)
              ->orWhereNotNull('error_code');
        });
    }

    public function scopeReceived($query)
    {
        return $query->byEventType('webhook_received')->orderBy('created_at', 'desc');
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Create an audit log entry for a payment event.
     * 
     * @param Payment $payment
     * @param string $eventType
     * @param array $data
     * @return self
     */
    public static function logEvent(Payment $payment, string $eventType, array $data = []): self
    {
        return static::create(array_merge([
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'event_type' => $eventType,
            'our_timestamp' => now(),
        ], $data));
    }

    /**
     * Get human-readable description of this audit log.
     */
    public function getDescriptionAttribute(): string
    {
        $actor = match ($this->actor) {
            'system' => 'System',
            'hitpay_webhook' => 'HitPay Webhook',
            'user_verify' => 'User Verification',
            'admin' => 'Admin',
            default => $this->actor,
        };

        $event = match ($this->event_type) {
            'checkout_created' => 'Checkout created',
            'webhook_received' => 'Webhook received',
            'signature_verified' => 'Signature verified',
            'webhook_processed' => 'Webhook processed',
            'payment_activated' => 'Subscription activated',
            'email_sent' => 'Email sent',
            'verification_checked' => 'Client verification',
            'payment_expired' => 'Payment expired',
            'payment_failed' => 'Payment failed',
            'manual_investigation' => 'Manual investigation',
            default => $this->event_type,
        };

        $status = '';
        if ($this->amount_mismatch) {
            $status .= ' [AMOUNT MISMATCH]';
        }
        if ($this->signature_valid === false) {
            $status .= ' [SIGNATURE INVALID]';
        }
        if ($this->is_duplicate) {
            $status .= ' [DUPLICATE]';
        }
        if ($this->error_code) {
            $status .= " [ERROR: {$this->error_code}]";
        }

        return "{$actor}: {$event}{$status}";
    }
}
