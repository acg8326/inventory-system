<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceUsageLog extends Model
{
    use HasFactory;
    
    protected $table = 'service_usage_log';
    
    protected $fillable = [
        'org_id',
        'client_id',
        'inventory_id',
        'quantity_used',
        'used_by',
        'date',
        'notes',
        'reason'
    ];
    
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity_used' => 'decimal:2',
        ];
    }
    
    // Relationship: ServiceUsageLog belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Relationship: ServiceUsageLog belongs to a client (optional)
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    
    // Relationship: ServiceUsageLog belongs to an inventory item
    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }
    
    // Relationship: ServiceUsageLog belongs to a user (who logged the usage)
    public function user()
    {
        return $this->belongsTo(User::class, 'used_by', 'id');
    }
    
    // Scope: Usage logs by organization
    public function scopeByOrg($query, $orgId)
    {
        return $query->where('org_id', $orgId);
    }
    
    // Scope: Usage logs by date range
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }
    
    // Scope: Usage logs by client
    public function scopeByClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }
    
    // Scope: Usage logs by inventory item
    public function scopeByInventory($query, $inventoryId)
    {
        return $query->where('inventory_id', $inventoryId);
    }
    
    // Business logic: Get total quantity used for an inventory item
    public static function getTotalUsedForItem($inventoryId, $startDate = null, $endDate = null)
    {
        $query = static::where('inventory_id', $inventoryId);
        
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }
        
        return $query->sum('quantity_used');
    }
}
