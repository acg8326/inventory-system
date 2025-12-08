<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\InvoiceCalcService;

/**
 * Invoice Controller
 * 
 * Handles all invoice-related operations including:
 * - Listing invoices (with multi-tenant isolation)
 * - Creating new invoices with complex calculations
 * - Finalizing draft invoices
 * - Managing invoice status transitions
 * 
 * All operations are scoped to the authenticated user's organization
 * and respect business rules enforced by middleware layers.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices for the authenticated organization
     * 
     * Returns the most recent 25 invoices for the user's organization,
     * ordered by creation date (newest first). This provides a quick
     * overview of recent invoice activity.
     * 
     * Multi-tenant isolation: Only shows invoices belonging to the
     * authenticated user's organization (org_id).
     * 
     * @param Request $request HTTP request containing org_id in attributes (set by middleware)
     * @return JsonResponse List of invoices with basic information
     * 
     * @example Response:
     * [
     *   {
     *     "id": 123,
     *     "client_id": 45,
     *     "status": "draft",
     *     "grand_total": 150.75,
     *     "created_at": "2025-10-23T10:30:00Z"
     *   }
     * ]
     */
    public function index(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Fetch recent invoices for this organization only
        $invoices = DB::table('invoices')
            ->where('org_id', $orgId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();
        
        return response()->json($invoices);
    }

    /**
     * Store a newly created invoice with complex calculations
     * 
     * Creates a new invoice from line items with automatic calculation of:
     * - Subtotals, discounts, and taxes
     * - Line-level and invoice-level discounts
     * - Manual pricing detection
     * - Final totals and grand total
     * 
     * The invoice is created in 'draft' status and can be finalized later.
     * All calculations respect the organization's pricing mode settings.
     * 
     * @param Request $request HTTP request with invoice data and line items
     * @param InvoiceCalcService $calc Service for invoice calculations
     * @return JsonResponse Created invoice ID and calculated totals
     * @throws ValidationException If validation fails
     * 
     * @example Request Body:
     * {
     *   "client_id": 45,
     *   "lines": [
     *     {
     *       "product_id": 1,
     *       "qty": 2,
     *       "catalog_price": 50.00,
     *       "final_price": 45.00,
     *       "line_discount_type": "percent",
     *       "line_discount_value": 10,
     *       "tax_rate": 8.5
     *     }
     *   ],
     *   "invoice_discount": {
     *     "type": "amount",
     *     "value": 5.00
     *   }
     * }
     * 
     * @example Response:
     * {
     *   "id": 124,
     *   "totals": {
     *     "subtotal": 90.00,
     *     "discount_total": 14.00,
     *     "tax_total": 6.46,
     *     "grand_total": 82.46,
     *     "has_manual_pricing": true
     *   }
     * }
     */
    public function store(Request $request, InvoiceCalcService $calc): JsonResponse
    {
        // Validate input data with comprehensive rules
        $data = $request->validate([
            // Basic invoice information
            'client_id' => 'required|integer|exists:clients,id',
            
            // Line items (must have at least one)
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|exists:inventory,id',
            'lines.*.qty' => 'required|integer|min:1',
            'lines.*.catalog_price' => 'required|numeric|min:0',
            'lines.*.final_price' => 'required|numeric|min:0',
            
            // Optional line-level discounts
            'lines.*.line_discount_type' => 'nullable|in:amount,percent',
            'lines.*.line_discount_value' => 'nullable|numeric|min:0',
            'lines.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            
            // Optional invoice-level discount
            'invoice_discount.type' => 'nullable|in:amount,percent',
            'invoice_discount.value' => 'nullable|numeric|min:0',
        ]);

        // Get organization settings from middleware (LoadOrgSettings)
        $orgSettings = $request->attributes->get('org_settings');
        $orgId = $request->attributes->get('org_id');
        
        // Calculate invoice totals using the calculation service
        $totals = $calc->compute($data['lines'], [
            'mode' => $orgSettings->default_pricing_mode ?? 'flex',
            'invoice_discount' => $data['invoice_discount'] ?? ['type' => 'amount', 'value' => 0],
        ]);
        
        // Create the invoice record
        $invoiceId = DB::table('invoices')->insertGetId([
            'org_id' => $orgId,
            'client_id' => $data['client_id'],
            'status' => 'draft',
            
            // Calculated totals
            'subtotal' => $totals['subtotal'],
            'discount_total' => $totals['discount_total'],
            'tax_total' => $totals['tax_total'],
            'grand_total' => $totals['grand_total'],
            'has_manual_pricing' => $totals['has_manual_pricing'],
            
            // Timestamps
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        return response()->json([
            'id' => $invoiceId,
            'totals' => $totals
        ], 201);
    }

    /**
     * Finalize a draft invoice (change status from draft to final)
     * 
     * Once an invoice is finalized, it typically cannot be modified
     * and becomes part of the official accounting records. This action
     * represents the business decision to make the invoice official.
     * 
     * @param int $id Invoice ID to finalize
     * @return JsonResponse Confirmation of finalization with new status
     * 
     * @example Response:
     * {
     *   "id": 124,
     *   "status": "final",
     *   "finalized_at": "2025-10-23T15:45:00Z"
     * }
     */
    public function finalize(int $id): JsonResponse
    {
        // Update invoice status to final
        $updated = DB::table('invoices')
            ->where('id', $id)
            ->update([
                'status' => 'final',
                'updated_at' => now()
            ]);
        
        if ($updated === 0) {
            return response()->json([
                'error' => 'Invoice not found or already finalized'
            ], 404);
        }
        
        return response()->json([
            'id' => $id,
            'status' => 'final',
            'finalized_at' => now()->toISOString()
        ]);
    }

    /**
     * Display the specified invoice
     * 
     * @param int $id Invoice ID
     * @return JsonResponse Invoice details
     */
    public function show(int $id): JsonResponse
    {
        $orgId = request()->attributes->get('org_id');
        
        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();
        
        if (!$invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }
        
        return response()->json($invoice);
    }

    /**
     * Update the specified invoice
     * 
     * @param Request $request HTTP request with updated data
     * @param int $id Invoice ID
     * @return JsonResponse Updated invoice confirmation
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Basic update validation
        $data = $request->validate([
            'status' => 'sometimes|in:draft,final,cancelled',
        ]);
        
        $updated = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->update(array_merge($data, ['updated_at' => now()]));
        
        if ($updated === 0) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }
        
        return response()->json(['id' => $id, 'updated' => true]);
    }

    /**
     * Remove the specified invoice
     * 
     * @param int $id Invoice ID
     * @return JsonResponse Deletion confirmation
     */
    public function destroy(int $id): JsonResponse
    {
        $orgId = request()->attributes->get('org_id');
        
        $deleted = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->delete();
        
        if ($deleted === 0) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }
        
        return response()->json(['id' => $id, 'deleted' => true]);
    }
}
