<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrgSetting extends Model
{
    use HasFactory;
    
    protected $primaryKey = 'org_id';
    public $incrementing = false;
    
    protected $fillable = [
        'org_id',
        'business_type',
        'invoices_enabled',
        'customer_reports_enabled', 
        'invoice_customization_enabled',
        'default_pricing_mode',
        'default_tax_rate',
        'low_stock_threshold',
        'inventory_mode',
        'allow_stock_restoration',
        'require_void_approval',
        'void_time_limit_hours',
        'stock_deduction_timing'
    ];
    
    protected function casts(): array
    {
        return [
            'invoices_enabled' => 'boolean',
            'customer_reports_enabled' => 'boolean',
            'invoice_customization_enabled' => 'boolean',
            'allow_stock_restoration' => 'boolean',
            'require_void_approval' => 'boolean',
            'void_time_limit_hours' => 'integer',
            'low_stock_threshold' => 'integer',
            'default_tax_rate' => 'decimal:2',
        ];
    }
    
    // Relationship: OrgSetting belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Business logic: Check if organization uses invoice-based inventory
    public function isInvoiceBasedInventory()
    {
        return $this->inventory_mode === 'invoice';
    }
    
    // Business logic: Check if organization uses usage-based inventory
    public function isUsageBasedInventory()
    {
        return $this->inventory_mode === 'usage';
    }
    
    // Business logic: Check if stock restoration is allowed
    public function canRestoreStock()
    {
        return $this->allow_stock_restoration;
    }
    
    // Business logic: Check if void approval is required
    public function requiresVoidApproval()
    {
        return $this->require_void_approval;
    }
    
    // Business logic: Get stock deduction timing
    public function getStockDeductionTiming()
    {
        return $this->stock_deduction_timing ?? 'final';
    }
}
