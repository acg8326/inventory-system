<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\ServiceUsageLog;
use App\Models\Inventory;
use App\Services\UsageStockHandler;
use Illuminate\Support\Facades\Auth;

/**
 * Client Controller
 * 
 * Manages client/customer information for organizations.
 * All operations are scoped to the authenticated user's organization
 * to ensure multi-tenant data isolation.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class ClientController extends Controller
{
    /**
     * Display a listing of clients for the authenticated organization
     * 
     * Returns all clients belonging to the user's organization,
     * ordered by name for easy browsing.
     * 
     * @param Request $request HTTP request containing org_id in attributes (set by middleware)
     * @return JsonResponse List of clients
     */
    public function index(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Fetch clients for this organization with invoice information
        // has_invoices is true if the client has any unpaid or paid invoices
        $clients = DB::table('clients')
            ->leftJoin('invoices', function ($join) use ($orgId) {
                $join->on('clients.id', '=', 'invoices.client_id')
                    ->where('invoices.org_id', '=', $orgId)
                    ->whereIn('invoices.status', ['unpaid', 'paid']);
            })
            ->select(
                'clients.id',
                'clients.org_id',
                'clients.name',
                'clients.email',
                'clients.phone',
                'clients.notes',
                'clients.created_at',
                'clients.updated_at',
                DB::raw('COUNT(DISTINCT invoices.id) > 0 as has_invoices'),
                DB::raw('COUNT(DISTINCT invoices.id) as invoice_count')
            )
            ->where('clients.org_id', $orgId)
            ->groupBy('clients.id', 'clients.org_id', 'clients.name', 'clients.email', 'clients.phone', 'clients.notes', 'clients.created_at', 'clients.updated_at')
            ->orderBy('clients.name')
            ->get()
            ->map(function ($client) {
                // Convert has_invoices to boolean
                $client->has_invoices = (bool) $client->has_invoices;
                $client->invoice_count = (int) $client->invoice_count;
                return $client;
            });
        
        return response()->json($clients);
    }

    /**
     * Store a newly created client in storage
     * 
     * Creates a new client record with automatic organization assignment
     * and comprehensive validation of client data.
     * 
     * @param Request $request HTTP request with client data
     * @return JsonResponse Created client information
     * @throws ValidationException If validation fails
     */
    public function store(Request $request): JsonResponse
    {
        // Validate client data (only fields that exist in database)
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Get organization ID from middleware
        $orgId = $request->attributes->get('org_id');
        
        // Normalize email to lowercase for case-insensitive uniqueness
        if (!empty($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        // Check for duplicate email within organization (if email provided)
        if (!empty($data['email'])) {
            $existingClient = DB::table('clients')
                ->where('org_id', $orgId)
                ->whereRaw('LOWER(email) = ?', [strtolower($data['email'])])
                ->first();
                
            if ($existingClient) {
                return response()->json([
                    'error' => 'Email already exists for another client in your organization'
                ], 422);
            }
        }
        
        // Create the client record (only with existing database columns)
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $orgId,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Return the created client
        $client = DB::table('clients')->where('id', $clientId)->first();
        
        return response()->json($client, 201);
    }

    /**
     * Display the specified client
     * 
     * @param Request $request HTTP request
     * @param int $id Client ID
     * @return JsonResponse Client details
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
        
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        return response()->json($client);
    }

    /**
     * Update the specified client in storage
     * 
     * @param Request $request HTTP request with updated data
     * @param int $id Client ID
     * @return JsonResponse Updated client confirmation
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Validate update data (only fields that exist in database)
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:1000',
        ]);
        
        // Check if client exists and belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Normalize email to lowercase for case-insensitive uniqueness
        if (isset($data['email']) && !empty($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        // Check for duplicate email (excluding current client, if email provided)
        if (isset($data['email']) && !empty($data['email'])) {
            $existingClient = DB::table('clients')
                ->where('org_id', $orgId)
                ->whereRaw('LOWER(email) = ?', [strtolower($data['email'])])
                ->where('id', '!=', $id)
                ->first();
                
            if ($existingClient) {
                return response()->json([
                    'error' => 'Email already exists for another client in your organization'
                ], 422);
            }
        }
        
        // Update the client
        DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->update(array_merge($data, ['updated_at' => now()]));
        
        // Return updated client
        $updatedClient = DB::table('clients')->where('id', $id)->first();
        
        return response()->json($updatedClient);
    }

    /**
     * Remove the specified client from storage
     * 
     * @param Request $request HTTP request
     * @param int $id Client ID
     * @return JsonResponse Deletion confirmation
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Check if client exists and belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Check if client has any invoices
        $invoiceCount = DB::table('invoices')
            ->where('client_id', $id)
            ->where('org_id', $orgId)
            ->count();
            
        if ($invoiceCount > 0) {
            return response()->json([
                'error' => 'Cannot delete client with existing invoices',
                'invoice_count' => $invoiceCount
            ], 422);
        }
        
        // Delete the client
        DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->delete();
        
        return response()->json([
            'id' => $id,
            'deleted' => true,
            'message' => 'Client deleted successfully'
        ]);
    }

    /**
     * Get client balance and invoice summary
     * 
     * @param Request $request HTTP request
     * @param int $id Client ID
     * @return JsonResponse Client balance information
     */
    public function balance(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Verify client belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Calculate balance summary
        $balanceSummary = DB::table('invoices')
            ->where('client_id', $id)
            ->where('org_id', $orgId)
            ->selectRaw('
                COUNT(*) as total_invoices,
                SUM(grand_total) as total_amount,
                SUM(CASE WHEN status = "draft" THEN grand_total ELSE 0 END) as draft_total,
                SUM(CASE WHEN status = "unpaid" THEN grand_total ELSE 0 END) as unpaid_total
            ')
            ->first();
        
        return response()->json([
            'client_id' => $id,
            'client_name' => $client->name,
            'balance_summary' => $balanceSummary
        ]);
    }

    /**
     * Get client's invoices
     * 
     * @param Request $request HTTP request
     * @param int $id Client ID
     * @return JsonResponse List of client's invoices
     */
    public function invoices(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Verify client belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Get client's invoices
        $invoices = DB::table('invoices')
            ->where('client_id', $id)
            ->where('org_id', $orgId)
            ->orderByDesc('created_at')
            ->get();
        
        return response()->json([
            'client_id' => $id,
            'client_name' => $client->name,
            'invoices' => $invoices
        ]);
    }
    
    /**
     * Log service usage for a client
     * 
     * Creates a usage log entry for service-based businesses.
     * Automatically deducts stock if organization uses usage-based inventory.
     * 
     * @param Request $request HTTP request with usage data
     * @param int $id Client ID
     * @return JsonResponse Usage log confirmation
     */
    public function logUsage(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Verify client exists and belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Validate usage data
        $data = $request->validate([
            'inventory_id' => 'required|exists:inventory,id',
            'quantity_used' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000'
        ]);
        
        // Verify inventory belongs to same organization
        $inventory = Inventory::where('id', $data['inventory_id'])
            ->where('org_id', $orgId)
            ->first();
            
        if (!$inventory) {
            return response()->json(['error' => 'Inventory item not found'], 404);
        }
        
        try {
            DB::beginTransaction();
            
            // Create usage log
            $usageLog = ServiceUsageLog::create([
                'org_id' => $orgId,
                'client_id' => $id,
                'inventory_id' => $data['inventory_id'],
                'quantity_used' => $data['quantity_used'],
                'date' => $data['date'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'used_by' => Auth::id()
            ]);
            
            // Process stock deduction if using usage-based inventory
            $usageStockHandler = app(UsageStockHandler::class);
            $usageStockHandler->processUsageLogging($usageLog);
            
            DB::commit();
            
            return response()->json([
                'ok' => true,
                'message' => 'Usage logged successfully',
                'usage_log' => $usageLog->load(['client:id,name', 'inventory:id,name,unit']),
                'inventory_updated' => true
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Client usage logging failed', ['client_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to log usage. Please try again.'
            ], 500);
        }
    }
    
    /**
     * Get client's usage history
     * 
     * Returns all service usage logs for a specific client.
     * 
     * @param Request $request HTTP request
     * @param int $id Client ID
     * @return JsonResponse Client usage history
     */
    public function usageHistory(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Verify client exists and belongs to organization
        $client = DB::table('clients')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }
        
        // Get pagination parameters
        $limit = $request->get('limit', 50);
        $page = $request->get('page', 1);
        $offset = ($page - 1) * $limit;
        
        // Get usage history
        $usageHistory = ServiceUsageLog::where('client_id', $id)
            ->where('org_id', $orgId)
            ->with(['inventory:id,name,unit'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->get();
        
        // Get total count
        $totalCount = ServiceUsageLog::where('client_id', $id)
            ->where('org_id', $orgId)
            ->count();
        
        // Get usage summary
        $usageSummary = ServiceUsageLog::where('client_id', $id)
            ->where('org_id', $orgId)
            ->selectRaw('
                COUNT(*) as total_entries,
                SUM(quantity_used) as total_quantity_used,
                COUNT(DISTINCT inventory_id) as unique_items_used,
                MIN(date) as first_usage_date,
                MAX(date) as last_usage_date
            ')
            ->first();
        
        return response()->json([
            'client_id' => $id,
            'client_name' => $client->name,
            'usage_history' => $usageHistory,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'has_more' => ($offset + $limit) < $totalCount
            ],
            'summary' => $usageSummary
        ]);
    }
    
    /**
     * Update a usage log entry
     * 
     * Modifies an existing usage log and adjusts stock accordingly.
     * 
     * @param Request $request HTTP request with updated usage data
     * @param int $clientId Client ID
     * @param int $usageId Usage log ID
     * @return JsonResponse Update confirmation
     */
    public function updateUsage(Request $request, int $clientId, int $usageId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Find usage log
        $usageLog = ServiceUsageLog::where('id', $usageId)
            ->where('client_id', $clientId)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$usageLog) {
            return response()->json(['error' => 'Usage log not found'], 404);
        }
        
        // Validate update data
        $data = $request->validate([
            'quantity_used' => 'required|numeric|min:0',
            'date' => 'sometimes|date',
            'reason' => 'sometimes|string|max:255',
            'notes' => 'nullable|string|max:1000'
        ]);
        
        try {
            DB::beginTransaction();
            
            // Handle stock adjustment if quantity changed
            if ($data['quantity_used'] != $usageLog->quantity_used) {
                $usageStockHandler = app(UsageStockHandler::class);
                $usageStockHandler->correctUsageEntry($usageLog, $data['quantity_used']);
            } else {
                // Just update the usage log without stock changes
                $usageLog->update([
                    'date' => $data['date'] ?? $usageLog->date,
                    'reason' => $data['reason'] ?? $usageLog->reason,
                    'notes' => $data['notes'] ?? $usageLog->notes
                ]);
            }
            
            DB::commit();
            
            return response()->json([
                'ok' => true,
                'message' => 'Usage updated successfully',
                'usage_log' => $usageLog->fresh()->load(['client:id,name', 'inventory:id,name,unit'])
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Client usage update failed', ['usage_id' => $usageId, 'error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to update usage. Please try again.'
            ], 500);
        }
    }
    
    /**
     * Delete a usage log entry
     * 
     * Removes a usage log and restores stock if applicable.
     * 
     * @param Request $request HTTP request
     * @param int $clientId Client ID
     * @param int $usageId Usage log ID
     * @return JsonResponse Deletion confirmation
     */
    public function deleteUsage(Request $request, int $clientId, int $usageId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Find usage log
        $usageLog = ServiceUsageLog::where('id', $usageId)
            ->where('client_id', $clientId)
            ->where('org_id', $orgId)
            ->first();
            
        if (!$usageLog) {
            return response()->json(['error' => 'Usage log not found'], 404);
        }
        
        try {
            DB::beginTransaction();
            
            // Delete usage and restore stock
            $usageStockHandler = app(UsageStockHandler::class);
            $usageStockHandler->deleteUsageEntry($usageLog);
            
            DB::commit();
            
            return response()->json([
                'ok' => true,
                'message' => 'Usage deleted successfully',
                'usage_id' => $usageId,
                'stock_restored' => true
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Client usage deletion failed', ['usage_id' => $usageId, 'error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to delete usage. Please try again.'
            ], 500);
        }
    }
}
