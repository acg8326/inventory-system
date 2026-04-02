<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Invoice extends Model
{
    use HasFactory;
    
    /**
     * Payment terms options
     */
    public const TERMS = [
        'due_on_receipt' => 'Due on Receipt',
        'net_7' => 'Net 7 Days',
        'net_15' => 'Net 15 Days',
        'net_30' => 'Net 30 Days',
        'net_60' => 'Net 60 Days',
        'custom' => 'Custom',
    ];
    
    protected $fillable = [
        'org_id',
        'client_id',
        'invoice_number',
        'status',
        'invoice_date',
        'due_date',
        'terms',
        'notes',
        'tagged_user_ids',
        'assigned_by',
        'internal_note',
        'subtotal',
        'discount_total',
        'tax_total',
        'grand_total',
        'has_manual_pricing'
    ];
    
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'has_manual_pricing' => 'boolean',
            'tagged_user_ids' => 'array',
        ];
    }
    
    /**
     * Calculate due date based on terms
     */
    public function calculateDueDate(?string $terms = null): ?Carbon
    {
        $terms = $terms ?? $this->terms;
        $invoiceDate = $this->invoice_date ?? Carbon::now();
        
        return match($terms) {
            'due_on_receipt' => $invoiceDate,
            'net_7' => $invoiceDate->copy()->addDays(7),
            'net_15' => $invoiceDate->copy()->addDays(15),
            'net_30' => $invoiceDate->copy()->addDays(30),
            'net_60' => $invoiceDate->copy()->addDays(60),
            default => null,
        };
    }
    
    /**
     * Check if invoice is past due
     */
    public function isPastDue(): bool
    {
        if (!$this->due_date) {
            return false;
        }
        return Carbon::now()->startOfDay()->gt($this->due_date) && $this->status !== 'paid';
    }
    
    /**
     * Get days until due or days overdue
     */
    public function getDaysUntilDue(): ?int
    {
        if (!$this->due_date) {
            return null;
        }
        return Carbon::now()->startOfDay()->diffInDays($this->due_date, false);
    }
    
    // Relationship: Invoice belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Relationship: Invoice belongs to a client
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    // Relationship: Invoice is assigned/tagged to multiple users
    public function taggedUsers()
    {
        $ids = $this->tagged_user_ids ?? [];
        return User::whereIn('id', $ids)->get();
    }
    
    // Relationship: Invoice has many invoice lines
    public function invoiceLines()
    {
        return $this->hasMany(InvoiceLine::class);
    }
    
    // Relationship: Invoice has many audit logs
    public function auditLogs()
    {
        return $this->hasMany(InvoiceAudit::class);
    }
    
    // Business logic: Check if invoice is overdue
    public function isOverdue()
    {
        return $this->status === 'overdue';
    }
    
    // Business logic: Calculate totals from line items
    public function calculateTotals()
    {
        $lines = $this->invoiceLines;
        
        $subtotal = $lines->sum(function ($line) {
            return $line->qty * $line->final_price;
        });
        
        $taxTotal = $lines->sum(function ($line) {
            return ($line->qty * $line->final_price) * ($line->tax_rate / 100);
        });
        
        $this->subtotal = $subtotal;
        $this->tax_total = $taxTotal;
        $this->grand_total = $subtotal - $this->discount_total + $taxTotal;
        
        return $this->grand_total;
    }
    
    // Scope: Get overdue invoices
    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }
    
    // Scope: Get draft invoices  
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }
    
    // Scope: Get unpaid invoices  
    public function scopeUnpaid($query)
    {
        return $query->where('status', 'unpaid');
    }
    
    // Scope: Get paid invoices
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
    
    // Scope: Invoices by organization
    public function scopeByOrg($query, $orgId)
    {
        return $query->where('org_id', $orgId);
    }
}
