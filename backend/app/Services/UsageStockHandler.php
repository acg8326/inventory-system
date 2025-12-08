<?php

namespace App\Services;

use App\Models\ServiceUsageLog;
use App\Models\Inventory;
use App\Models\OrgSetting;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;

/**
 * Usage Stock Handler
 * 
 * Handles stock deduction for usage-based inventory operations.
 * Manages service/clinic-style inventory where stock is deducted
 * when usage is logged rather than when invoices are created.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class UsageStockHandler
{
    protected $stockService;
    
    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    /**
     * Process stock deduction when usage is logged
     * 
     * @param ServiceUsageLog $usageLog
     * @return bool
     * @throws \Exception
     */
    public function processUsageLogging($usageLog)
    {
        // Get organization settings
        $orgSettings = OrgSetting::where('org_id', $usageLog->org_id)->first();
        
        // Only process if organization uses usage-based inventory
        if (!$orgSettings || !$orgSettings->isUsageBasedInventory()) {
            return true; // Skip for invoice-based organizations
        }
        
        // Validate that inventory item exists
        $inventory = Inventory::find($usageLog->inventory_id);
        if (!$inventory) {
            throw new \Exception("Inventory item not found");
        }
        
        // Validate quantity
        if ($usageLog->quantity_used <= 0) {
            throw new \Exception("Usage quantity must be greater than zero");
        }
        
        try {
            // Deduct stock
            $this->stockService->deductStock(
                $usageLog->inventory_id,
                $usageLog->quantity_used,
                'usage',
                $usageLog->id,
                "Usage logged: {$usageLog->reason}",
                [
                    'usage_log_id' => $usageLog->id,
                    'client_id' => $usageLog->client_id,
                    'used_by' => $usageLog->used_by,
                    'date' => $usageLog->date->format('Y-m-d'),
                    'notes' => $usageLog->notes,
                    'inventory_name' => $inventory->name
                ]
            );
            
            return true;
            
        } catch (\Exception $e) {
            \Log::error("Failed to deduct stock for usage log", [
                'usage_log_id' => $usageLog->id,
                'inventory_id' => $usageLog->inventory_id,
                'quantity' => $usageLog->quantity_used,
                'error' => $e->getMessage()
            ]);
            
            throw new \Exception("Failed to deduct stock: " . $e->getMessage());
        }
    }
    
    /**
     * Correct usage entry and adjust stock accordingly
     * 
     * @param ServiceUsageLog $usageLog
     * @param float $newQuantity
     * @return bool
     * @throws \Exception
     */
    public function correctUsageEntry($usageLog, $newQuantity)
    {
        if ($newQuantity < 0) {
            throw new \Exception("Usage quantity cannot be negative");
        }
        
        $oldQuantity = $usageLog->quantity_used;
        $difference = $oldQuantity - $newQuantity;
        
        try {
            if ($difference > 0) {
                // Over-reported usage - restore excess stock
                $this->stockService->addStock(
                    $usageLog->inventory_id,
                    $difference,
                    'usage_correction',
                    $usageLog->id,
                    "Usage correction - over-reported by {$difference}",
                    [
                        'usage_log_id' => $usageLog->id,
                        'old_quantity' => $oldQuantity,
                        'new_quantity' => $newQuantity,
                        'correction_type' => 'over_reported'
                    ]
                );
            } elseif ($difference < 0) {
                // Under-reported usage - deduct additional stock
                $additionalQuantity = abs($difference);
                $this->stockService->deductStock(
                    $usageLog->inventory_id,
                    $additionalQuantity,
                    'usage_correction',
                    $usageLog->id,
                    "Usage correction - under-reported by {$additionalQuantity}",
                    [
                        'usage_log_id' => $usageLog->id,
                        'old_quantity' => $oldQuantity,
                        'new_quantity' => $newQuantity,
                        'correction_type' => 'under_reported'
                    ]
                );
            }
            
            // Update the usage log with new quantity
            $usageLog->update(['quantity_used' => $newQuantity]);
            
            return true;
            
        } catch (\Exception $e) {
            \Log::error("Failed to correct usage entry", [
                'usage_log_id' => $usageLog->id,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'error' => $e->getMessage()
            ]);
            
            throw new \Exception("Failed to correct usage entry: " . $e->getMessage());
        }
    }
    
    /**
     * Delete usage entry and restore stock
     * 
     * @param ServiceUsageLog $usageLog
     * @return bool
     * @throws \Exception
     */
    public function deleteUsageEntry($usageLog)
    {
        if ($usageLog->quantity_used > 0) {
            try {
                // Restore all stock from this usage
                $this->stockService->addStock(
                    $usageLog->inventory_id,
                    $usageLog->quantity_used,
                    'usage_deletion',
                    $usageLog->id,
                    "Usage log deleted - stock restored",
                    [
                        'usage_log_id' => $usageLog->id,
                        'restored_quantity' => $usageLog->quantity_used,
                        'deleted_by' => Auth::id(),
                        'client_id' => $usageLog->client_id
                    ]
                );
                
            } catch (\Exception $e) {
                \Log::error("Failed to restore stock when deleting usage entry", [
                    'usage_log_id' => $usageLog->id,
                    'quantity_to_restore' => $usageLog->quantity_used,
                    'error' => $e->getMessage()
                ]);
                
                throw new \Exception("Failed to restore stock: " . $e->getMessage());
            }
        }
        
        // Delete the usage log
        $usageLog->delete();
        
        return true;
    }
    
    /**
     * Validate stock availability before logging usage
     * 
     * @param int $inventoryId
     * @param float $quantity
     * @return array Validation results
     */
    public function validateUsageAvailability($inventoryId, $quantity)
    {
        $results = [
            'valid' => true,
            'errors' => [],
            'warnings' => []
        ];
        
        $inventory = Inventory::find($inventoryId);
        if (!$inventory) {
            $results['errors'][] = "Inventory item not found";
            $results['valid'] = false;
            return $results;
        }
        
        if ($quantity <= 0) {
            $results['errors'][] = "Usage quantity must be greater than zero";
            $results['valid'] = false;
        }
        
        if (!$this->stockService->hasSufficientStock($inventoryId, $quantity)) {
            $available = $this->stockService->getCurrentStock($inventoryId);
            $results['errors'][] = "Insufficient stock for {$inventory->name}. Available: {$available}, Required: {$quantity}";
            $results['valid'] = false;
        }
        
        // Check if usage will trigger low stock
        $remainingStock = $this->stockService->getCurrentStock($inventoryId) - $quantity;
        $threshold = $inventory->low_stock_threshold ?? $inventory->reorder_level;
        
        if ($remainingStock <= $threshold) {
            $results['warnings'][] = "Usage will trigger low stock alert for {$inventory->name}";
        }
        
        return $results;
    }
    
    /**
     * Get usage summary for inventory item
     * 
     * @param int $inventoryId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getUsageSummary($inventoryId, $startDate = null, $endDate = null)
    {
        $inventory = Inventory::find($inventoryId);
        if (!$inventory) {
            throw new \Exception("Inventory item not found");
        }
        
        $query = ServiceUsageLog::where('inventory_id', $inventoryId);
        
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }
        
        $usageLogs = $query->with(['client:id,name', 'inventory:id,name'])
            ->orderByDesc('date')
            ->get();
        
        $totalUsed = $usageLogs->sum('quantity_used');
        
        return [
            'inventory_id' => $inventoryId,
            'inventory_name' => $inventory->name,
            'current_stock' => $inventory->qty_on_hand,
            'total_used' => $totalUsed,
            'usage_count' => $usageLogs->count(),
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'recent_usage' => $usageLogs->take(10)->toArray()
        ];
    }
    
    /**
     * Get client usage history
     * 
     * @param int $clientId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getClientUsageHistory($clientId, $limit = 50)
    {
        return ServiceUsageLog::where('client_id', $clientId)
            ->with(['inventory:id,name,unit'])
            ->orderByDesc('date')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Get usage statistics for organization
     * 
     * @param int $orgId
     * @param string $period 'daily', 'weekly', 'monthly'
     * @return array
     */
    public function getUsageStatistics($orgId, $period = 'monthly')
    {
        $query = ServiceUsageLog::where('org_id', $orgId)
            ->with(['inventory:id,name']);
        
        // Adjust query based on period
        switch ($period) {
            case 'daily':
                $query->where('date', '>=', now()->subDays(30));
                break;
            case 'weekly':
                $query->where('date', '>=', now()->subWeeks(12));
                break;
            case 'monthly':
            default:
                $query->where('date', '>=', now()->subMonths(12));
                break;
        }
        
        $usageLogs = $query->get();
        
        // Group by inventory item
        $groupedUsage = $usageLogs->groupBy('inventory_id');
        
        $statistics = [];
        foreach ($groupedUsage as $inventoryId => $logs) {
            $inventory = $logs->first()->inventory;
            $statistics[] = [
                'inventory_id' => $inventoryId,
                'inventory_name' => $inventory ? $inventory->name : 'Unknown',
                'total_quantity' => $logs->sum('quantity_used'),
                'usage_count' => $logs->count(),
                'average_per_usage' => $logs->avg('quantity_used'),
                'last_used' => $logs->max('date')
            ];
        }
        
        // Sort by total quantity used
        usort($statistics, function ($a, $b) {
            return $b['total_quantity'] <=> $a['total_quantity'];
        });
        
        return $statistics;
    }
}