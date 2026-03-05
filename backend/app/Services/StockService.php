<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Stock Service
 *
 * Central service for all stock-related operations including:
 * - Stock deduction and addition with validation
 * - Optimistic locking for concurrent access
 * - Complete audit trail of all movements
 * - Low stock checking and alerts
 *
 * @author GoSevia Development Team
 *
 * @version 1.0
 */
class StockService
{
    /**
     * Deduct stock from inventory item with validation and audit trail
     *
     * @param  int  $inventoryId  Inventory item ID
     * @param  int|float  $quantity  Quantity to deduct
     * @param  string  $referenceType  Type of reference (invoice, usage, adjustment)
     * @param  int  $referenceId  ID of the reference record
     * @param  string  $reason  Human-readable reason for deduction
     * @param  array  $metadata  Additional context data
     * @return bool True if successful
     *
     * @throws \Exception If insufficient stock or concurrent modification
     */
    public function deductStock($inventoryId, $quantity, $referenceType, $referenceId, $reason, $metadata = [])
    {
        return DB::transaction(function () use ($inventoryId, $quantity, $referenceType, $referenceId, $reason, $metadata) {

            // Validate inputs
            $this->validateStockOperation($inventoryId, $quantity);

            // Get current inventory with version for optimistic locking
            $inventory = Inventory::find($inventoryId);
            if (! $inventory) {
                throw new \Exception('Inventory item not found');
            }

            $currentVersion = $inventory->version;
            $quantityBefore = $inventory->qty_on_hand;

            // Check if sufficient stock is available
            if ($quantityBefore < $quantity) {
                throw new \Exception("Insufficient stock. Available: {$quantityBefore}, Requested: {$quantity}");
            }

            // Update stock with optimistic locking
            $updated = DB::table('inventory')
                ->where('id', $inventoryId)
                ->where('version', $currentVersion)
                ->update([
                    'qty_on_hand' => $quantityBefore - $quantity,
                    'version' => $currentVersion + 1,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new \Exception('Stock was modified by another user. Please try again.');
            }

            // Create audit trail
            InventoryMovement::createMovement(
                $inventoryId,
                Auth::id(),
                $quantityBefore,
                -$quantity, // Negative for deduction
                $referenceType,
                $referenceId,
                $reason,
                $metadata
            );

            // Check for low stock alert (use item's reorder_level or global fallback)
            $newQuantity = $quantityBefore - $quantity;
            $globalThreshold = \DB::table('org_settings')
                ->where('org_id', $inventory->org_id)
                ->value('default_low_stock_threshold') ?? 0;
            $effectiveThreshold = $inventory->getEffectiveReorderLevel($globalThreshold);
            if ($effectiveThreshold > 0 && $newQuantity <= $effectiveThreshold) {
                $this->triggerLowStockAlert($inventory, $newQuantity);
            }

            return true;
        });
    }

    /**
     * Add stock to inventory item with audit trail
     *
     * @param  int  $inventoryId  Inventory item ID
     * @param  int|float  $quantity  Quantity to add
     * @param  string  $referenceType  Type of reference (restock, correction, return)
     * @param  int  $referenceId  ID of the reference record
     * @param  string  $reason  Human-readable reason for addition
     * @param  array  $metadata  Additional context data
     * @return bool True if successful
     */
    public function addStock($inventoryId, $quantity, $referenceType, $referenceId, $reason, $metadata = [])
    {
        return DB::transaction(function () use ($inventoryId, $quantity, $referenceType, $referenceId, $reason, $metadata) {

            // Validate inputs
            $this->validateStockOperation($inventoryId, $quantity);

            // Get current inventory with version for optimistic locking
            $inventory = Inventory::find($inventoryId);
            if (! $inventory) {
                throw new \Exception('Inventory item not found');
            }

            $currentVersion = $inventory->version;
            $quantityBefore = $inventory->qty_on_hand;

            // Update stock with optimistic locking
            $updated = DB::table('inventory')
                ->where('id', $inventoryId)
                ->where('version', $currentVersion)
                ->update([
                    'qty_on_hand' => $quantityBefore + $quantity,
                    'version' => $currentVersion + 1,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new \Exception('Stock was modified by another user. Please try again.');
            }

            // Create audit trail
            InventoryMovement::createMovement(
                $inventoryId,
                Auth::id(),
                $quantityBefore,
                $quantity, // Positive for addition
                $referenceType,
                $referenceId,
                $reason,
                $metadata
            );

            return true;
        });
    }

    /**
     * Validate stock operation inputs
     *
     * @param  int  $inventoryId
     * @param  int|float  $quantity
     *
     * @throws \Exception If validation fails
     */
    protected function validateStockOperation($inventoryId, $quantity)
    {
        if ($quantity <= 0) {
            throw new \Exception('Quantity must be greater than zero');
        }

        if (! is_numeric($quantity)) {
            throw new \Exception('Quantity must be a valid number');
        }

        if (! $inventoryId || ! is_numeric($inventoryId)) {
            throw new \Exception('Invalid inventory ID');
        }
    }

    /**
     * Check if inventory item has sufficient stock
     *
     * @param  int  $inventoryId
     * @param  int|float  $quantity
     * @return bool
     */
    public function hasSufficientStock($inventoryId, $quantity)
    {
        $inventory = Inventory::find($inventoryId);

        return $inventory && $inventory->qty_on_hand >= $quantity;
    }

    /**
     * Get current stock level for inventory item
     *
     * @param  int  $inventoryId
     * @return int|null
     */
    public function getCurrentStock($inventoryId)
    {
        $inventory = Inventory::find($inventoryId);

        return $inventory ? $inventory->qty_on_hand : null;
    }

    /**
     * Trigger low stock alert for inventory item.
     *
     * Dispatches a LowStockDetected event which the listener will
     * convert into database notifications (+ optional email) for
     * org admins.  The listener handles dedup (1-hour cooldown).
     *
     * @param  Inventory  $inventory
     * @param  int  $currentQuantity
     */
    protected function triggerLowStockAlert($inventory, $currentQuantity)
    {
        \Log::info("Low stock detected for {$inventory->name} (qty: {$currentQuantity})", [
            'inventory_id' => $inventory->id,
            'org_id' => $inventory->org_id,
            'threshold' => $inventory->reorder_level,
        ]);

        \App\Events\LowStockDetected::dispatch(
            $inventory->fresh(), // fresh() ensures we have the latest model state
            $currentQuantity
        );
    }

    /**
     * Get stock movement history for inventory item
     *
     * @param  int  $inventoryId
     * @param  int  $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getMovementHistory($inventoryId, $limit = 50)
    {
        return InventoryMovement::where('inventory_id', $inventoryId)
            ->with(['user:id,name', 'inventory:id,name'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Reconcile stock levels by comparing calculated vs actual stock
     *
     * @param  int  $inventoryId
     * @return array Reconciliation report
     */
    public function reconcileStock($inventoryId)
    {
        $inventory = Inventory::find($inventoryId);
        if (! $inventory) {
            throw new \Exception('Inventory item not found');
        }

        // Calculate expected stock from movements
        $movements = InventoryMovement::where('inventory_id', $inventoryId)->get();
        $calculatedStock = 0;

        if ($movements->count() > 0) {
            // Get the initial stock from first movement
            $firstMovement = $movements->sortBy('created_at')->first();
            $calculatedStock = $firstMovement->quantity_before;

            // Apply all movements
            foreach ($movements->sortBy('created_at') as $movement) {
                $calculatedStock += $movement->quantity_changed;
            }
        }

        return [
            'inventory_id' => $inventoryId,
            'current_stock' => $inventory->qty_on_hand,
            'calculated_stock' => $calculatedStock,
            'discrepancy' => $inventory->qty_on_hand - $calculatedStock,
            'movements_count' => $movements->count(),
            'last_movement' => $movements->sortByDesc('created_at')->first(),
        ];
    }
}
