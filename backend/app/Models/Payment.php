<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'org_id',
        'invoice_number',
        'plan',
        'subtotal',
        'vat_rate',
        'vat_amount',
        'upgrade_credit',
        'amount',
        'currency',
        'months',
        'status',
        'type',
        'provider',
        'checkout_session_id',
        'payment_id',
        'payment_method',
        'period_start',
        'period_end',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'upgrade_credit' => 'decimal:2',
            'amount' => 'decimal:2',
            'months' => 'integer',
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function org()
    {
        return $this->belongsTo(Org::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(PaymentAuditLog::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeForOrg($query, int $orgId)
    {
        return $query->where('org_id', $orgId);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get formatted amount (e.g., "₱2,499.00")
     */
    public function getFormattedAmountAttribute(): string
    {
        return '₱' . number_format($this->amount, 2);
    }

    /**
     * Get formatted subtotal (e.g., "₱3,999.00")
     */
    public function getFormattedSubtotalAttribute(): string
    {
        return '₱' . number_format($this->subtotal ?? $this->amount, 2);
    }

    /**
     * Get formatted VAT amount (e.g., "₱479.88")
     */
    public function getFormattedVatAmountAttribute(): string
    {
        return '₱' . number_format($this->vat_amount ?? 0, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Number Generator
    |--------------------------------------------------------------------------
    */

    /**
     * Generate next subscription invoice number.
     * Format: GSV-{YEAR}-{SEQUENTIAL} e.g. GSV-2026-0001
     */
    public static function generateInvoiceNumber(): string
    {
        return DB::transaction(function () {
            $year = date('Y');
            $prefix = "GSV-{$year}-";

            $lastPayment = static::where('invoice_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByRaw('CAST(SUBSTRING(invoice_number, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                ->first();

            if ($lastPayment && $lastPayment->invoice_number) {
                $lastNum = (int) substr($lastPayment->invoice_number, strlen($prefix));
                $nextNum = $lastNum + 1;
            } else {
                $nextNum = 1;
            }

            return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Get human-readable status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'paid' => 'Paid',
            'failed' => 'Failed',
            'expired' => 'Expired',
            'refunded' => 'Refunded',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get human-readable type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'new' => 'New Subscription',
            'renewal' => 'Renewal',
            'upgrade' => 'Plan Upgrade',
            default => ucfirst($this->type),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function markAsPaid(string $paymentId = null, string $paymentMethod = null): void
    {
        $this->update([
            'status' => 'paid',
            'payment_id' => $paymentId ?? $this->payment_id,
            'payment_method' => $paymentMethod ?? $this->payment_method,
            'paid_at' => now(),
        ]);
    }

    public function markAsFailed(): void
    {
        $this->update(['status' => 'failed']);
    }

    public function markAsExpired(): void
    {
        $this->update(['status' => 'expired']);
    }
}
