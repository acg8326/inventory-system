<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\ServiceUsageLog;
use App\Models\Inventory;
use App\Services\UsageStockHandler;

/**
 * Usage Controller
 * 
 * Manages service usage logs and related stock operations for organizations
 * that use usage-based inventory management (typically service/clinic businesses).
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class UsageController extends Controller
{
    /**
     * Get all usage logs for the organization
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $query = ServiceUsageLog::where('org_id', $user->org_id)
            ->with(['client:id,name', 'inventory:id,name,unit']);
        
        // Apply filters
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }
        
        if ($request->has('inventory_id')) {
            $query->where('inventory_id', $request->inventory_id);
        }
        
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }
        
        // Pagination
        $limit = $request->get('limit', 50);
        $page = $request->get('page', 1);
        $offset = ($page - 1) * $limit;
        
        $totalCount = $query->count();
        $usageLogs = $query->orderByDesc('date')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $usageLogs,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'has_more' => ($offset + $limit) < $totalCount
            ]
        ]);
    }
    
    /**
     * Store a new usage log
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'inventory_id' => 'required|exists:inventories,id',
            'quantity_used' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Verify client and inventory belong to same organization
        $client = DB::table('clients')
            ->where('id', $request->client_id)
            ->where('org_id', $user->org_id)
            ->first();
            
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found or does not belong to your organization'
            ], 404);
        }
        
        $inventory = Inventory::where('id', $request->inventory_id)
            ->where('org_id', $user->org_id)
            ->first();
            
        if (!$inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found or does not belong to your organization'
            ], 404);
        }
        
        // Validate stock availability
        $usageStockHandler = app(UsageStockHandler::class);
        $validation = $usageStockHandler->validateUsageAvailability(
            $request->inventory_id, 
            $request->quantity_used
        );
        
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Usage validation failed',
                'errors' => $validation['errors']
            ], 422);
        }
        
        try {
            DB::beginTransaction();
            
            // Create usage log
            $usageLog = ServiceUsageLog::create([
                'org_id' => $user->org_id,
                'client_id' => $request->client_id,
                'inventory_id' => $request->inventory_id,
                'quantity_used' => $request->quantity_used,
                'date' => $request->date,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'used_by' => $user->id
            ]);
            
            // Process stock deduction
            $usageStockHandler->processUsageLogging($usageLog);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'data' => $usageLog->load(['client:id,name', 'inventory:id,name,unit']),
                'message' => 'Usage logged successfully',
                'warnings' => $validation['warnings'] ?? []
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Usage logging failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to log usage. Please try again.'
            ], 500);
        }
    }
    
    /**
     * Show specific usage log
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        $usageLog = ServiceUsageLog::where('id', $id)
            ->where('org_id', $user->org_id)
            ->with(['client:id,name,email,phone', 'inventory:id,name,unit,qty_on_hand'])
            ->first();
        
        if (!$usageLog) {
            return response()->json([
                'success' => false,
                'message' => 'Usage log not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $usageLog
        ]);
    }
    
    /**
     * Update usage log
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        $usageLog = ServiceUsageLog::where('id', $id)
            ->where('org_id', $user->org_id)
            ->first();
        
        if (!$usageLog) {
            return response()->json([
                'success' => false,
                'message' => 'Usage log not found'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'quantity_used' => 'required|numeric|min:0',
            'date' => 'sometimes|date',
            'reason' => 'sometimes|string|max:255',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        try {
            DB::beginTransaction();
            
            $usageStockHandler = app(UsageStockHandler::class);
            
            // Handle stock adjustment if quantity changed
            if ($request->quantity_used != $usageLog->quantity_used) {
                $usageStockHandler->correctUsageEntry($usageLog, $request->quantity_used);
            } else {
                // Just update the usage log without stock changes
                $usageLog->update($request->only(['date', 'reason', 'notes']));
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'data' => $usageLog->fresh()->load(['client:id,name', 'inventory:id,name,unit']),
                'message' => 'Usage updated successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Usage update failed', ['usage_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update usage. Please try again.'
            ], 500);
        }
    }
    
    /**
     * Delete usage log
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        $usageLog = ServiceUsageLog::where('id', $id)
            ->where('org_id', $user->org_id)
            ->first();
        
        if (!$usageLog) {
            return response()->json([
                'success' => false,
                'message' => 'Usage log not found'
            ], 404);
        }
        
        try {
            DB::beginTransaction();
            
            // Delete usage and restore stock
            $usageStockHandler = app(UsageStockHandler::class);
            $usageStockHandler->deleteUsageEntry($usageLog);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Usage deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Usage deletion failed', ['usage_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete usage. Please try again.'
            ], 500);
        }
    }
    
    /**
     * Get usage statistics for organization
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();
        $period = $request->get('period', 'monthly');
        
        $usageStockHandler = app(UsageStockHandler::class);
        $statistics = $usageStockHandler->getUsageStatistics($user->org_id, $period);
        
        return response()->json([
            'success' => true,
            'period' => $period,
            'statistics' => $statistics
        ]);
    }
    
    /**
     * Get usage summary by client
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clientSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $query = ServiceUsageLog::where('org_id', $user->org_id)
            ->with(['client:id,name']);
        
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }
        
        $usageLogs = $query->get();
        
        // Group by client
        $clientSummary = $usageLogs->groupBy('client_id')->map(function ($logs, $clientId) {
            $client = $logs->first()->client;
            return [
                'client_id' => $clientId,
                'client_name' => $client ? $client->name : 'Unknown',
                'total_usage_count' => $logs->count(),
                'total_quantity_used' => $logs->sum('quantity_used'),
                'unique_items_used' => $logs->unique('inventory_id')->count(),
                'last_usage_date' => $logs->max('date')
            ];
        })->values();
        
        // Sort by total quantity used
        $clientSummary = $clientSummary->sortByDesc('total_quantity_used')->values();
        
        return response()->json([
            'success' => true,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'client_summary' => $clientSummary
        ]);
    }
    
    /**
     * Validate usage before logging
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateUsage(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'inventory_id' => 'required|exists:inventories,id',
            'quantity_used' => 'required|numeric|min:0.01'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Verify inventory belongs to organization
        $inventory = Inventory::where('id', $request->inventory_id)
            ->where('org_id', $user->org_id)
            ->first();
            
        if (!$inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item not found'
            ], 404);
        }
        
        $usageStockHandler = app(UsageStockHandler::class);
        $validation = $usageStockHandler->validateUsageAvailability(
            $request->inventory_id, 
            $request->quantity_used
        );
        
        return response()->json([
            'success' => true,
            'validation' => $validation,
            'inventory' => [
                'id' => $inventory->id,
                'name' => $inventory->name,
                'current_stock' => $inventory->qty_on_hand,
                'unit' => $inventory->unit
            ]
        ]);
    }
}