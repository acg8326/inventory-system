<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'org_id',
        'inventory_id',
        'user_id',
        'reference_type',
        'reference_id',
        'quantity_before',
        'quantity_changed',
        'quantity_after',
        'reason',
        'metadata'
    ];
    
    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_changed' => 'integer',
            'quantity_after' => 'integer',
            'metadata' => 'array',
        ];
    }
    
    // Relationship: Movement belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Relationship: Movement belongs to an inventory item
    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }
    
    // Relationship: Movement belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    // Scope: Movements by organization
    public function scopeByOrg($query, $orgId)
    {
        return $query->where('org_id', $orgId);
    }
    
    // Scope: Movements by inventory item
    public function scopeByInventory($query, $inventoryId)
    {
        return $query->where('inventory_id', $inventoryId);
    }
    
    // Scope: Movements by reference type
    public function scopeByReferenceType($query, $type)
    {
        return $query->where('reference_type', $type);
    }
    
    // Scope: Movements by date range
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
    
    // Business logic: Check if movement is a deduction
    public function isDeduction()
    {
        return $this->quantity_changed < 0;
    }
    
    // Business logic: Check if movement is an addition
    public function isAddition()
    {
        return $this->quantity_changed > 0;
    }
    
    // Business logic: Get absolute quantity changed
    public function getAbsoluteQuantity()
    {
        return abs($this->quantity_changed);
    }
    
    // Static method: Create movement record
    public static function createMovement($inventoryId, $userId, $quantityBefore, $quantityChanged, $referenceType, $referenceId, $reason, $metadata = null)
    {
        $inventory = Inventory::find($inventoryId);
        
        return static::create([
            'org_id' => $inventory->org_id,
            'inventory_id' => $inventoryId,
            'user_id' => $userId,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'quantity_before' => $quantityBefore,
            'quantity_changed' => $quantityChanged,
            'quantity_after' => $quantityBefore + $quantityChanged,
            'reason' => $reason,
            'metadata' => $metadata
        ]);
    }
}