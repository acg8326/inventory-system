<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    use HasFactory;
    
    protected $table = 'inventory';
    
    protected $fillable = [
        'org_id',
        'sku',
        'name',
        'category',
        'unit',
        'catalog_price',
        'qty_on_hand',
        'reorder_level',
        'version',
        'low_stock_threshold'
    ];
    
    protected function casts(): array
    {
        return [
            'catalog_price' => 'decimal:2',
            'qty_on_hand' => 'integer',
            'reorder_level' => 'integer',
            'version' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }
    
    // Relationship: Inventory belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Relationship: Inventory has many invoice lines
    public function invoiceLines()
    {
        return $this->hasMany(InvoiceLine::class, 'product_id');
    }
    
    // Relationship: Inventory has many usage logs
    public function usageLogs()
    {
        return $this->hasMany(ServiceUsageLog::class);
    }
    
    // Relationship: Inventory has many stock movements
    public function movements()
    {
        return $this->hasMany(InventoryMovement::class);
    }
    
    // Business logic: Check if item is low in stock
    public function isLowStock()
    {
        $threshold = $this->low_stock_threshold ?? $this->reorder_level;
        return $this->qty_on_hand <= $threshold;
    }
    
    // Scope: Get low stock items
    public function scopeLowStock($query)
    {
        return $query->whereRaw('qty_on_hand <= COALESCE(low_stock_threshold, reorder_level)');
    }
    
    // Scope: Get items by organization
    public function scopeByOrg($query, $orgId)
    {
        return $query->where('org_id', $orgId);
    }
    
    // Business logic: Check if sufficient stock is available
    public function hasSufficientStock($quantity)
    {
        return $this->qty_on_hand >= $quantity;
    }
    
    // Business logic: Get available stock quantity
    public function getAvailableStock()
    {
        return max(0, $this->qty_on_hand);
    }
}
