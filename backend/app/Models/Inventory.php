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
        'low_stock_threshold',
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

    /**
     * Check if item is low in stock.
     * Uses the item's reorder_level if set (> 0), otherwise falls back
     * to the org-wide default_low_stock_threshold.
     */
    public function isLowStock(?int $globalThreshold = null): bool
    {
        $threshold = $this->getEffectiveReorderLevel($globalThreshold);

        return $threshold > 0 && $this->qty_on_hand <= $threshold;
    }

    /**
     * Get the effective reorder level for this item.
     * Returns the item's own reorder_level if > 0, otherwise the global fallback.
     */
    public function getEffectiveReorderLevel(?int $globalThreshold = null): int
    {
        if ($this->reorder_level > 0) {
            return $this->reorder_level;
        }

        return $globalThreshold ?? 0;
    }

    /**
     * Scope: Get low stock items.
     * Items with their own reorder_level > 0 use that threshold.
     * Items with reorder_level = 0 use the provided global threshold.
     */
    public function scopeLowStock($query, ?int $globalThreshold = null)
    {
        return $query->where(function ($q) use ($globalThreshold) {
            // Items with their own reorder level set
            $q->where(function ($sub) {
                $sub->where('reorder_level', '>', 0)
                    ->whereColumn('qty_on_hand', '<=', 'reorder_level');
            });
            // Items without reorder level but below global threshold
            if ($globalThreshold && $globalThreshold > 0) {
                $q->orWhere(function ($sub) use ($globalThreshold) {
                    $sub->where(function ($inner) {
                        $inner->where('reorder_level', 0)
                            ->orWhereNull('reorder_level');
                    })->where('qty_on_hand', '<=', $globalThreshold);
                });
            }
        });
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
