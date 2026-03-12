<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\InvoiceLine;
use App\Models\ServiceUsageLog;
use App\Models\OrgSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Stock Integrity Service
 * 
 * Validates stock data integrity and provides correction capabilities.
 * Performs audits, detects discrepancies, and provides stock reconciliation
 * for both invoice-based and usage-based inventory systems.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class StockIntegrityService
{
    /**
     * Perform comprehensive inventory audit
     * 
     * @param int|null $inventoryId Specific inventory item to audit, null for all
     * @param bool $fixDiscrepancies Whether to automatically fix minor discrepancies
     * @return array Audit results
     */
    public function performInventoryAudit($inventoryId = null, $fixDiscrepancies = false)
    {
        $auditResults = [
            'timestamp' => now()->toISOString(),
            'items_audited' => 0,
            'discrepancies_found' => 0,
            'discrepancies_fixed' => 0,
            'errors' => [],
            'warnings' => [],
            'details' => []
        ];
        
        $query = Inventory::query();
        if ($inventoryId) {
            $query->where('id', $inventoryId);
        }
        
        $inventoryItems = $query->get();
        $auditResults['items_audited'] = $inventoryItems->count();
        
        foreach ($inventoryItems as $item) {
            $itemAudit = $this->auditInventoryItem($item, $fixDiscrepancies);
            
            if ($itemAudit['has_discrepancy']) {
                $auditResults['discrepancies_found']++;
                
                if ($itemAudit['was_fixed']) {
                    $auditResults['discrepancies_fixed']++;
                }
            }
            
            $auditResults['details'][] = $itemAudit;
            
            // Collect errors and warnings
            $auditResults['errors'] = array_merge($auditResults['errors'], $itemAudit['errors']);
            $auditResults['warnings'] = array_merge($auditResults['warnings'], $itemAudit['warnings']);
        }
        
        return $auditResults;
    }
    
    /**
     * Audit specific inventory item
     * 
     * @param Inventory $inventory
     * @param bool $fixDiscrepancies
     * @return array
     */
    protected function auditInventoryItem($inventory, $fixDiscrepancies = false)
    {
        $result = [
            'inventory_id' => $inventory->id,
            'inventory_name' => $inventory->name,
            'current_stock' => $inventory->qty_on_hand,
            'calculated_stock' => 0,
            'discrepancy' => 0,
            'has_discrepancy' => false,
            'was_fixed' => false,
            'errors' => [],
            'warnings' => [],
            'movement_summary' => []
        ];
        
        try {
            // Calculate stock based on movements
            $calculatedStock = $this->calculateStockFromMovements($inventory->id);
            $result['calculated_stock'] = $calculatedStock;
            
            // Check for discrepancy
            $discrepancy = $inventory->qty_on_hand - $calculatedStock;
            $result['discrepancy'] = $discrepancy;
            
            if (abs($discrepancy) > 0.01) { // Allow for minor floating point differences
                $result['has_discrepancy'] = true;
                
                $message = "Stock discrepancy for {$inventory->name}: ";
                $message .= "Recorded: {$inventory->qty_on_hand}, ";
                $message .= "Calculated: {$calculatedStock}, ";
                $message .= "Difference: {$discrepancy}";
                
                if (abs($discrepancy) > ($inventory->qty_on_hand * 0.1)) {
                    // Major discrepancy (>10%)
                    $result['errors'][] = $message;
                } else {
                    // Minor discrepancy
                    $result['warnings'][] = $message;
                    
                    // Auto-fix minor discrepancies if requested
                    if ($fixDiscrepancies && abs($discrepancy) <= 5) {
                        $this->fixStockDiscrepancy($inventory, $calculatedStock, $discrepancy);
                        $result['was_fixed'] = true;
                    }
                }
            }
            
            // Get movement summary
            $result['movement_summary'] = $this->getMovementSummary($inventory->id);
            
            // Additional validation checks
            $this->performAdditionalValidation($inventory, $result);
            
        } catch (\Exception $e) {
            $result['errors'][] = "Audit failed for {$inventory->name}: " . $e->getMessage();
        }
        
        return $result;
    }
    
    /**
     * Calculate stock based on inventory movements
     * 
     * @param int $inventoryId
     * @return float
     */
    protected function calculateStockFromMovements($inventoryId)
    {
        $movements = InventoryMovement::where('inventory_id', $inventoryId)
            ->orderBy('created_at')
            ->get();

        if ($movements->isEmpty()) {
            return 0;
        }

        // Start from the first movement's quantity_before (initial stock)
        $runningStock = $movements->first()->quantity_before;

        foreach ($movements as $movement) {
            $runningStock += $movement->quantity_changed;
        }

        return $runningStock;
    }
    
    /**
     * Get movement summary for inventory item
     * 
     * @param int $inventoryId
     * @return array
     */
    protected function getMovementSummary($inventoryId)
    {
        $movements = InventoryMovement::where('inventory_id', $inventoryId)
            ->selectRaw('reference_type, reason, COUNT(*) as count, SUM(quantity_changed) as total_quantity')
            ->groupBy('reference_type', 'reason')
            ->get();

        $summary = [
            'total_in' => 0,
            'total_out' => 0,
            'by_reason' => [],
        ];

        foreach ($movements as $movement) {
            if ($movement->total_quantity > 0) {
                $summary['total_in'] += $movement->total_quantity;
            } else {
                $summary['total_out'] += abs($movement->total_quantity);
            }

            $key = $movement->reference_type . '_' . $movement->reason;
            $summary['by_reason'][$key] = [
                'count' => $movement->count,
                'total_quantity' => $movement->total_quantity,
            ];
        }

        return $summary;
    }
    
    /**
     * Fix stock discrepancy by creating adjustment movement
     * 
     * @param Inventory $inventory
     * @param float $correctStock
     * @param float $discrepancy
     * @return bool
     */
    protected function fixStockDiscrepancy($inventory, $correctStock, $discrepancy)
    {
        try {
            DB::beginTransaction();
            
            // Update the inventory record
            $inventory->update(['qty_on_hand' => $correctStock]);
            
            // Create adjustment movement
            InventoryMovement::create([
                'inventory_id' => $inventory->id,
                'org_id' => $inventory->org_id,
                'user_id' => Auth::id() ?? $inventory->org->users()->where('role', 'admin')->value('id'),
                'reference_type' => 'adjustment',
                'reference_id' => null,
                'quantity_before' => $inventory->qty_on_hand,
                'quantity_changed' => $correctStock - $inventory->qty_on_hand,
                'quantity_after' => $correctStock,
                'reason' => 'Automatic stock adjustment - integrity audit correction',
                'metadata' => [
                    'audit_correction' => true,
                    'old_stock' => $inventory->qty_on_hand,
                    'calculated_stock' => $correctStock,
                    'discrepancy' => $discrepancy,
                    'timestamp' => now()->toISOString(),
                ],
            ]);
            
            DB::commit();
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to fix stock discrepancy", [
                'inventory_id' => $inventory->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Perform additional validation checks
     * 
     * @param Inventory $inventory
     * @param array &$result
     */
    protected function performAdditionalValidation($inventory, &$result)
    {
        // Check for negative stock
        if ($inventory->qty_on_hand < 0) {
            $result['errors'][] = "Negative stock detected for {$inventory->name}: {$inventory->qty_on_hand}";
        }
        
        // Check for orphaned movements
        $orphanedMovements = $this->findOrphanedMovements($inventory->id);
        if ($orphanedMovements > 0) {
            $result['warnings'][] = "Found {$orphanedMovements} orphaned movements for {$inventory->name}";
        }
        
        // Check for missing movements
        $missingMovements = $this->findMissingMovements($inventory->id);
        if (count($missingMovements) > 0) {
            $result['warnings'][] = "Found " . count($missingMovements) . " transactions without corresponding movements for {$inventory->name}";
        }
        
        // Check stock levels
        if ($inventory->reorder_level > 0 && $inventory->qty_on_hand <= $inventory->reorder_level) {
            $result['warnings'][] = "Low stock alert for {$inventory->name}";
        }
    }
    
    /**
     * Find movements that reference non-existent transactions
     * 
     * @param int $inventoryId
     * @return int
     */
    protected function findOrphanedMovements($inventoryId)
    {
        $orgSettings = OrgSetting::where('org_id', Inventory::find($inventoryId)->org_id)->first();
        
        if (!$orgSettings) {
            return 0;
        }
        
        $orphanedCount = 0;
        
        if ($orgSettings->isInvoiceBasedInventory()) {
            // Check invoice-related movements — reference_id stores the invoice ID
            $orphanedCount += InventoryMovement::where('inventory_id', $inventoryId)
                ->where('reference_type', 'invoice')
                ->whereNotNull('reference_id')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('invoices')
                        ->whereColumn('invoices.id', 'inventory_movements.reference_id');
                })
                ->count();
        } else {
            // Check usage-related movements
            $orphanedCount += InventoryMovement::where('inventory_id', $inventoryId)
                ->where('reference_type', 'usage')
                ->whereNotNull('reference_id')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('service_usage_log')
                        ->whereColumn('service_usage_log.id', 'inventory_movements.reference_id');
                })
                ->count();
        }
        
        return $orphanedCount;
    }
    
    /**
     * Find transactions without corresponding movements
     * 
     * @param int $inventoryId
     * @return array
     */
    protected function findMissingMovements($inventoryId)
    {
        $inventory = Inventory::find($inventoryId);
        $orgSettings = OrgSetting::where('org_id', $inventory->org_id)->first();
        
        $missing = [];
        
        if (!$orgSettings) {
            return $missing;
        }
        
        if ($orgSettings->isInvoiceBasedInventory()) {
            // Find finalized invoices with lines for this product but no corresponding movement
            $invoiceLinesWithoutMovements = DB::table('invoice_lines')
                ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
                ->where('invoice_lines.product_id', $inventoryId)
                ->whereIn('invoices.status', ['unpaid', 'paid', 'overdue'])
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('inventory_movements')
                        ->where('reference_type', 'invoice')
                        ->whereColumn('inventory_movements.reference_id', 'invoices.id')
                        ->whereColumn('inventory_movements.inventory_id', 'invoice_lines.product_id');
                })
                ->select('invoice_lines.id', 'invoice_lines.invoice_id', 'invoice_lines.qty')
                ->get();

            foreach ($invoiceLinesWithoutMovements as $detail) {
                $missing[] = [
                    'type' => 'invoice',
                    'reference_id' => $detail->invoice_id,
                    'invoice_id' => $detail->invoice_id,
                    'quantity' => $detail->qty,
                ];
            }
        } else {
            // Check for usage logs without movements
            $missingUsageMovements = DB::table('service_usage_log')
                ->where('inventory_id', $inventoryId)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('inventory_movements')
                        ->where('reference_type', 'usage')
                        ->whereColumn('inventory_movements.reference_id', 'service_usage_log.id')
                        ->whereColumn('inventory_movements.inventory_id', 'service_usage_log.inventory_id');
                })
                ->select('id', 'client_id', 'quantity_used')
                ->get();

            foreach ($missingUsageMovements as $usage) {
                $missing[] = [
                    'type' => 'usage',
                    'reference_id' => $usage->id,
                    'client_id' => $usage->client_id,
                    'quantity' => $usage->quantity_used,
                ];
            }
        }
        
        return $missing;
    }
    
    /**
     * Reconcile inventory with system transactions
     * 
     * @param int $inventoryId
     * @param bool $createMissingMovements
     * @return array
     */
    public function reconcileInventory($inventoryId, $createMissingMovements = false)
    {
        $results = [
            'inventory_id' => $inventoryId,
            'reconciliation_performed' => false,
            'movements_created' => 0,
            'stock_adjusted' => false,
            'errors' => [],
            'actions_taken' => []
        ];
        
        try {
            DB::beginTransaction();
            
            $inventory = Inventory::find($inventoryId);
            if (!$inventory) {
                throw new \Exception("Inventory item not found");
            }
            
            // Find missing movements
            $missingMovements = $this->findMissingMovements($inventoryId);
            
            if ($createMissingMovements && count($missingMovements) > 0) {
                foreach ($missingMovements as $missing) {
                    $this->createMissingMovement($inventory, $missing);
                    $results['movements_created']++;
                    $results['actions_taken'][] = "Created missing {$missing['type']} movement for reference {$missing['reference_id']}";
                }
            }
            
            // Recalculate stock
            $calculatedStock = $this->calculateStockFromMovements($inventoryId);
            
            if (abs($inventory->qty_on_hand - $calculatedStock) > 0.01) {
                $inventory->update(['qty_on_hand' => $calculatedStock]);
                $results['stock_adjusted'] = true;
                $results['actions_taken'][] = "Adjusted stock from {$inventory->qty_on_hand} to {$calculatedStock}";
            }
            
            DB::commit();
            $results['reconciliation_performed'] = true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            $results['errors'][] = $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Create missing inventory movement
     * 
     * @param Inventory $inventory
     * @param array $missing
     */
    protected function createMissingMovement($inventory, $missing)
    {
        $quantityChanged = -abs($missing['quantity']); // Deduction

        InventoryMovement::create([
            'inventory_id' => $inventory->id,
            'org_id' => $inventory->org_id,
            'user_id' => Auth::id() ?? $inventory->org->users()->where('role', 'admin')->value('id'),
            'reference_type' => $missing['type'],
            'reference_id' => $missing['reference_id'],
            'quantity_before' => $inventory->qty_on_hand,
            'quantity_changed' => $quantityChanged,
            'quantity_after' => $inventory->qty_on_hand + $quantityChanged,
            'reason' => 'Auto-created during reconciliation',
            'metadata' => [
                'reconciliation_created' => true,
                'timestamp' => now()->toISOString(),
                'original_type' => $missing['type'],
            ],
        ]);
    }
    
    /**
     * Generate stock integrity report
     * 
     * @param int|null $orgId
     * @return array
     */
    public function generateIntegrityReport($orgId = null)
    {
        $query = Inventory::query();
        if ($orgId) {
            $query->where('org_id', $orgId);
        }
        
        $inventoryItems = $query->get();
        
        $report = [
            'timestamp' => now()->toISOString(),
            'organization_id' => $orgId,
            'total_items' => $inventoryItems->count(),
            'items_with_discrepancies' => 0,
            'items_with_negative_stock' => 0,
            'items_low_stock' => 0,
            'total_stock_value' => 0,
            'integrity_score' => 100,
            'recommendations' => []
        ];
        
        foreach ($inventoryItems as $item) {
            $calculatedStock = $this->calculateStockFromMovements($item->id);
            $discrepancy = abs($item->qty_on_hand - $calculatedStock);
            
            if ($discrepancy > 0.01) {
                $report['items_with_discrepancies']++;
            }
            
            if ($item->qty_on_hand < 0) {
                $report['items_with_negative_stock']++;
            }
            
            if ($item->reorder_level > 0 && $item->qty_on_hand <= $item->reorder_level) {
                $report['items_low_stock']++;
            }
            
            $report['total_stock_value'] += ($item->qty_on_hand * ($item->catalog_price ?? 0));
        }
        
        // Calculate integrity score
        $issueCount = $report['items_with_discrepancies'] + $report['items_with_negative_stock'];
        if ($report['total_items'] > 0) {
            $report['integrity_score'] = max(0, 100 - (($issueCount / $report['total_items']) * 100));
        }
        
        // Generate recommendations
        if ($report['items_with_discrepancies'] > 0) {
            $report['recommendations'][] = "Run inventory reconciliation for items with discrepancies";
        }
        
        if ($report['items_with_negative_stock'] > 0) {
            $report['recommendations'][] = "Investigate and correct negative stock levels";
        }
        
        if ($report['items_low_stock'] > 0) {
            $report['recommendations'][] = "Reorder items that are below low stock threshold";
        }
        
        return $report;
    }
}