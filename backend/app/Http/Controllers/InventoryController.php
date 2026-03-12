<?php

namespace App\Http\Controllers;

use App\Events\LowStockDetected;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\OrgSetting;
use App\Services\StockIntegrityService;
use App\Services\StockService;
use App\Services\UsageStockHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)
            ->orderBy('name')
            ->get();

        // Get global low stock threshold from org settings
        $globalThreshold = DB::table('org_settings')
            ->where('org_id', $user->org_id)
            ->value('default_low_stock_threshold') ?? 0;

        return response()->json([
            'success' => true,
            'data' => $inventory,
            'default_low_stock_threshold' => (int) $globalThreshold,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => [
                'required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('inventory')->where('org_id', $user->org_id),
            ],
            'sku' => [
                'nullable', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('inventory')->where('org_id', $user->org_id),
            ],
            'category' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:255',
            'catalog_price' => 'required|numeric|min:0',
            'qty_on_hand' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
        ], [
            'name.unique' => 'A product with this name already exists in your inventory.',
            'sku.unique' => 'A product with this SKU already exists in your inventory.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        $inventory = Inventory::create([
            'org_id' => $user->org_id,
            'name' => $request->name,
            'sku' => $request->sku,
            'category' => $request->category,
            'unit' => $request->unit,
            'catalog_price' => $request->catalog_price,
            'qty_on_hand' => $request->qty_on_hand,
            'reorder_level' => $request->reorder_level ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'data' => $inventory,
            'message' => 'Inventory item created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $inventory,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => [
                'required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('inventory')->where('org_id', $user->org_id)->ignore($inventory->id),
            ],
            'sku' => [
                'nullable', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('inventory')->where('org_id', $user->org_id)->ignore($inventory->id),
            ],
            'category' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:255',
            'catalog_price' => 'required|numeric|min:0',
            'qty_on_hand' => 'required|integer|min:0',
            'reorder_level' => 'nullable|integer|min:0',
        ], [
            'name.unique' => 'A product with this name already exists in your inventory.',
            'sku.unique' => 'A product with this SKU already exists in your inventory.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $inventory->update($request->only([
            'name', 'sku', 'category', 'unit', 'catalog_price', 'qty_on_hand', 'reorder_level',
        ]));

        // Check if stock is at or below reorder level after update (with global fallback)
        $globalThreshold = DB::table('org_settings')
            ->where('org_id', $user->org_id)
            ->value('default_low_stock_threshold') ?? 0;
        $effectiveThreshold = $inventory->getEffectiveReorderLevel($globalThreshold);
        if ($effectiveThreshold > 0 && $inventory->qty_on_hand <= $effectiveThreshold) {
            LowStockDetected::dispatch($inventory->fresh(), $inventory->qty_on_hand);
        }

        return response()->json([
            'success' => true,
            'data' => $inventory,
            'message' => 'Inventory item updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        // Block deletion if the product is referenced in any invoice line
        $invoiceCount = DB::table('invoice_lines')
            ->where('product_id', $inventory->id)
            ->count();

        if ($invoiceCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete this product — it is used in {$invoiceCount} invoice(s). You can set its stock to 0 instead.",
            ], 409);
        }

        DB::transaction(function () use ($inventory) {
            // Remove stock movement history for this item
            InventoryMovement::where('inventory_id', $inventory->id)->delete();

            $inventory->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Inventory item deleted successfully',
        ]);
    }

    /**
     * Get low stock items for the organization
     *
     * @return \Illuminate\Http\Response
     */
    public function lowStock(Request $request)
    {
        $user = $request->user();

        $globalThreshold = OrgSetting::where('org_id', $user->org_id)
            ->value('default_low_stock_threshold') ?? 10;

        $lowStock = Inventory::byOrg($user->org_id)
            ->lowStock($globalThreshold)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $lowStock,
            'count' => $lowStock->count(),
            'default_low_stock_threshold' => $globalThreshold,
        ]);
    }

    /**
     * Perform inventory audit
     *
     * @param  int|null  $id  Inventory item ID (optional)
     * @return \Illuminate\Http\Response
     */
    public function audit(Request $request, $id = null)
    {
        $user = $request->user();

        // If specific item requested, verify it belongs to organization
        if ($id) {
            $inventory = Inventory::byOrg($user->org_id)->find($id);
            if (! $inventory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Inventory item not found',
                ], 404);
            }
        }

        $fixDiscrepancies = $request->boolean('fix_discrepancies', false);

        $integrityService = app(StockIntegrityService::class);
        $auditResults = $integrityService->performInventoryAudit($id, $fixDiscrepancies);

        return response()->json([
            'success' => true,
            'audit_results' => $auditResults,
            'message' => 'Inventory audit completed',
        ]);
    }

    /**
     * Reconcile inventory item
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function reconcile(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        $createMissingMovements = $request->boolean('create_missing_movements', false);

        $integrityService = app(StockIntegrityService::class);
        $reconcileResults = $integrityService->reconcileInventory($id, $createMissingMovements);

        return response()->json([
            'success' => true,
            'reconcile_results' => $reconcileResults,
            'message' => 'Inventory reconciliation completed',
        ]);
    }

    /**
     * Get recent inventory movements across all items
     */
    public function recentMovements(Request $request)
    {
        $user = $request->user();
        $limit = $request->get('limit', 10);

        $movements = DB::table('inventory_movements')
            ->join('inventory', 'inventory_movements.inventory_id', '=', 'inventory.id')
            ->where('inventory_movements.org_id', $user->org_id)
            ->select(
                'inventory_movements.*',
                'inventory.name as item_name',
                'inventory.sku as item_sku',
                'inventory.unit as item_unit'
            )
            ->orderByDesc('inventory_movements.created_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'movements' => $movements,
        ]);
    }

    /**
     * Get inventory movements for an item
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function movements(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        $limit = $request->get('limit', 50);
        $movements = InventoryMovement::where('inventory_id', $id)
            ->where('org_id', $user->org_id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'inventory_id' => $id,
            'inventory_name' => $inventory->name,
            'movements' => $movements,
            'count' => $movements->count(),
        ]);
    }

    /**
     * Adjust inventory stock manually
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function adjustStock(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'adjustment_type' => 'required|in:add,deduct,set',
            'quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Block zero quantity for add/deduct (no-op that pollutes audit log)
        if (in_array($request->adjustment_type, ['add', 'deduct']) && $request->quantity == 0) {
            return response()->json([
                'success' => false,
                'errors' => ['quantity' => ['Quantity must be greater than 0 for add/deduct operations.']],
            ], 422);
        }

        try {
            DB::beginTransaction();

            $stockService = app(StockService::class);
            $oldStock = $inventory->qty_on_hand;

            switch ($request->adjustment_type) {
                case 'add':
                    $stockService->addStock(
                        $id,
                        $request->quantity,
                        'manual_adjustment',
                        null,
                        $request->reason,
                        [
                            'adjustment_type' => 'add',
                            'old_stock' => $oldStock,
                            'notes' => $request->notes,
                            'adjusted_by' => $user->id,
                        ]
                    );
                    break;

                case 'deduct':
                    $stockService->deductStock(
                        $id,
                        $request->quantity,
                        'manual_adjustment',
                        null,
                        $request->reason,
                        [
                            'adjustment_type' => 'deduct',
                            'old_stock' => $oldStock,
                            'notes' => $request->notes,
                            'adjusted_by' => $user->id,
                        ]
                    );
                    break;

                case 'set':
                    $newStock = $request->quantity;
                    $difference = $newStock - $oldStock;

                    if ($difference > 0) {
                        $stockService->addStock(
                            $id,
                            $difference,
                            'manual_adjustment',
                            null,
                            $request->reason,
                            [
                                'adjustment_type' => 'set',
                                'old_stock' => $oldStock,
                                'new_stock' => $newStock,
                                'notes' => $request->notes,
                                'adjusted_by' => $user->id,
                            ]
                        );
                    } elseif ($difference < 0) {
                        $stockService->deductStock(
                            $id,
                            abs($difference),
                            'manual_adjustment',
                            null,
                            $request->reason,
                            [
                                'adjustment_type' => 'set',
                                'old_stock' => $oldStock,
                                'new_stock' => $newStock,
                                'notes' => $request->notes,
                                'adjusted_by' => $user->id,
                            ]
                        );
                    }
                    break;
            }

            DB::commit();

            // Get updated inventory
            $updatedInventory = $inventory->fresh();

            return response()->json([
                'success' => true,
                'message' => 'Stock adjusted successfully',
                'inventory' => $updatedInventory,
                'adjustment' => [
                    'type' => $request->adjustment_type,
                    'quantity' => $request->quantity,
                    'old_stock' => $oldStock,
                    'new_stock' => $updatedInventory->qty_on_hand,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Stock adjustment failed', ['inventory_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to adjust stock. Please try again.',
            ], 500);
        }
    }

    /**
     * Get usage summary for inventory item
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function usageSummary(Request $request, $id)
    {
        $user = $request->user();
        $inventory = Inventory::byOrg($user->org_id)->find($id);

        if (! $inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found',
            ], 404);
        }

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $usageStockHandler = app(UsageStockHandler::class);
        $summary = $usageStockHandler->getUsageSummary($id, $startDate, $endDate);

        return response()->json([
            'success' => true,
            'usage_summary' => $summary,
        ]);
    }

    /**
     * Generate integrity report for all inventory
     *
     * @return \Illuminate\Http\Response
     */
    public function integrityReport(Request $request)
    {
        $user = $request->user();

        $integrityService = app(StockIntegrityService::class);
        $report = $integrityService->generateIntegrityReport($user->org_id);

        return response()->json([
            'success' => true,
            'integrity_report' => $report,
        ]);
    }
}
