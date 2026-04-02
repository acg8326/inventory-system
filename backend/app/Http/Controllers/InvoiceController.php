<?php

namespace App\Http\Controllers;

use App\Events\InvoiceOverdueDetected;
use App\Events\LowStockDetected;
use App\Models\Inventory;
use App\Models\Org;
use App\Services\InvoiceCalcService;
use App\Services\InvoiceEmailService;
use App\Services\InvoicePdfService;
use App\Services\PlanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
 *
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
     * @param  Request  $request  HTTP request containing org_id in attributes (set by middleware)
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
    public function index(Request $request, PlanService $planService): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');

        // Fetch all invoices for this organization
        $invoices = DB::table('invoices')
            ->where('org_id', $orgId)
            ->orderByDesc('id')
            ->get()
            ->map(function ($invoice) {
                // Calculate effective status based on actual due date
                if (in_array($invoice->status, ['unpaid', 'overdue']) &&
                    $invoice->due_date &&
                    now()->startOfDay()->gt($invoice->due_date)) {
                    $invoice->effective_status = 'overdue';
                } else if ($invoice->status === 'overdue') {
                    // DB status is 'overdue' but due date was extended — treat as unpaid
                    $invoice->effective_status = 'unpaid';
                } else {
                    $invoice->effective_status = $invoice->status;
                }

                // Include tagged users info (multi-user)
                $ids = json_decode($invoice->tagged_user_ids ?? '[]', true) ?: [];
                if (!empty($ids)) {
                    $invoice->tagged_users = DB::table('users')
                        ->whereIn('id', $ids)
                        ->select('id', 'name', 'email')
                        ->get()
                        ->all();
                } else {
                    $invoice->tagged_users = [];
                }

                return $invoice;
            });

        // Include invoice usage meta for plan limit display
        $org = Org::find($orgId);
        $currentMonthCount = DB::table('invoices')
            ->where('org_id', $orgId)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
        $invoiceLimit = $planService->getInvoiceLimit($org->plan ?? 'basic');

        return response()->json([
            'data' => $invoices,
            'meta' => [
                'invoice_usage' => [
                    'current' => $currentMonthCount,
                    'limit' => $invoiceLimit,
                    'remaining' => $invoiceLimit !== null ? max(0, $invoiceLimit - $currentMonthCount) : null,
                ],
            ],
        ]);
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
     * @param  Request  $request  HTTP request with invoice data and line items
     * @param  InvoiceCalcService  $calc  Service for invoice calculations
     * @return JsonResponse Created invoice ID and calculated totals
     *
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
    public function store(Request $request, InvoiceCalcService $calc, PlanService $planService): JsonResponse
    {
        // Get organization and check invoice limit
        $orgId = $request->attributes->get('org_id');
        $org = Org::find($orgId);

        // Count invoices created this month
        $currentMonthCount = DB::table('invoices')
            ->where('org_id', $orgId)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        // Check if org can create more invoices this month
        if (! $planService->canCreateInvoice($org, $currentMonthCount)) {
            $limit = $planService->getInvoiceLimit($org->plan ?? 'basic');

            return response()->json([
                'error' => 'Invoice limit reached',
                'message' => "Your plan allows a maximum of {$limit} invoices per month. Please upgrade to Growth for unlimited invoices.",
                'upgrade_required' => true,
                'current_count' => $currentMonthCount,
                'limit' => $limit,
            ], 403);
        }

        // Validate input data with comprehensive rules
        $data = $request->validate([
            // Basic invoice information
            'client_id' => 'required|integer|exists:clients,id',

            // Invoice dates and terms
            'invoice_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'terms' => 'nullable|string|in:due_on_receipt,net_7,net_15,net_30,net_60,custom',
            'notes' => 'nullable|string|max:1000',
            'tagged_user_ids' => 'nullable|array',
            'tagged_user_ids.*' => 'integer|exists:users,id',
            'internal_note' => 'nullable|string|max:2000',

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

        // Validate stock availability for each line item
        $stockErrors = [];
        foreach ($data['lines'] as $index => $line) {
            $inventory = DB::table('inventory')
                ->where('id', $line['product_id'])
                ->where('org_id', $orgId)
                ->first();

            if ($inventory && ! in_array($inventory->unit, ['Service', 'Hour'])) {
                $available = (int) $inventory->qty_on_hand;
                if ($line['qty'] > $available) {
                    $stockErrors[] = "Insufficient stock for \"{$inventory->name}\": requested {$line['qty']}, available {$available}";
                }
            }
        }

        if (! empty($stockErrors)) {
            return response()->json([
                'error' => 'Insufficient stock',
                'message' => $stockErrors[0],
                'stock_errors' => $stockErrors,
            ], 422);
        }

        // Calculate invoice totals using the calculation service
        $totals = $calc->compute($data['lines'], [
            'mode' => $orgSettings->default_pricing_mode ?? 'flex',
            'invoice_discount' => $data['invoice_discount'] ?? ['type' => 'amount', 'value' => 0],
        ]);

        // Reject invoices with zero or negative grand total
        if ($totals['grand_total'] <= 0) {
            return response()->json([
                'error' => 'Invalid total',
                'message' => 'Invoice grand total must be greater than zero. Check your discounts.',
            ], 422);
        }

        // Calculate due date from terms if not provided
        $invoiceDate = isset($data['invoice_date']) ? \Carbon\Carbon::parse($data['invoice_date']) : now();
        $dueDate = $data['due_date'] ?? null;

        if (! $dueDate && isset($data['terms'])) {
            $dueDate = match ($data['terms']) {
                'due_on_receipt' => $invoiceDate->copy(),
                'net_7' => $invoiceDate->copy()->addDays(7),
                'net_15' => $invoiceDate->copy()->addDays(15),
                'net_30' => $invoiceDate->copy()->addDays(30),
                'net_60' => $invoiceDate->copy()->addDays(60),
                default => null,
            };
        }

        // Generate invoice number
        $lastInvoice = DB::table('invoices')
            ->where('org_id', $orgId)
            ->orderByDesc('id')
            ->first();
        $invoiceNumber = 'INV-'.str_pad(($lastInvoice ? $lastInvoice->id + 1 : 1), 6, '0', STR_PAD_LEFT);

        // Create the invoice record
        $invoiceId = DB::table('invoices')->insertGetId([
            'org_id' => $orgId,
            'client_id' => $data['client_id'],
            'invoice_number' => $invoiceNumber,
            'status' => 'draft',

            // Dates and terms
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'terms' => $data['terms'] ?? 'net_30',
            'notes' => $data['notes'] ?? null,
            'tagged_user_ids' => !empty($data['tagged_user_ids']) ? json_encode(array_map('intval', $data['tagged_user_ids'])) : null,
            'assigned_by' => !empty($data['tagged_user_ids']) ? $request->user()->id : null,
            'internal_note' => $data['internal_note'] ?? null,

            // Calculated totals
            'subtotal' => $totals['subtotal'],
            'discount_total' => $totals['discount_total'],
            'tax_total' => $totals['tax_total'],
            'grand_total' => $totals['grand_total'],
            'has_manual_pricing' => $totals['has_manual_pricing'],

            // Timestamps
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Insert invoice lines
        foreach ($data['lines'] as $line) {
            DB::table('invoice_lines')->insert([
                'invoice_id' => $invoiceId,
                'product_id' => $line['product_id'],
                'qty' => $line['qty'],
                'catalog_price' => $line['catalog_price'],
                'final_price' => $line['final_price'],
                'line_discount_type' => $line['line_discount_type'] ?? 'amount',
                'line_discount_value' => $line['line_discount_value'] ?? 0,
                'tax_rate' => $line['tax_rate'] ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Notify tagged users
        if (!empty($data['tagged_user_ids'])) {
            try {
                $inv = DB::table('invoices')->where('id', $invoiceId)->first();
                foreach ($data['tagged_user_ids'] as $taggedId) {
                    $taggedUser = \App\Models\User::find($taggedId);
                    if ($taggedUser) {
                        $taggedUser->notify(new \App\Notifications\InvoiceTaggedNotification(
                            $inv,
                            $request->user(),
                            $data['internal_note'] ?? null
                        ));
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Failed to send invoice tag notification: ' . $e->getMessage());
            }
        }

        return response()->json([
            'id' => $invoiceId,
            'totals' => $totals,
        ], 201);
    }

    /**
     * Finalize a draft invoice (change status from draft to final)
     *
     * Once an invoice is finalized, it typically cannot be modified
     * and becomes part of the official accounting records. This action
     * represents the business decision to make the invoice official.
     *
     * When finalized, inventory quantities are deducted for each line item.
     *
     * @param  Request  $request  HTTP request
     * @param  int  $id  Invoice ID to finalize
     * @return JsonResponse Confirmation of finalization with new status
     *
     * @example Response:
     * {
     *   "id": 124,
     *   "status": "unpaid",
     *   "finalized_at": "2025-10-23T15:45:00Z"
     * }
     */
    public function finalize(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $userId = $request->user()->id;

        // Get the invoice
        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        if ($invoice->status !== 'draft') {
            return response()->json(['error' => 'Only draft invoices can be finalized'], 422);
        }

        // Get invoice lines
        $lines = DB::table('invoice_lines')
            ->where('invoice_id', $id)
            ->get();

        if ($lines->isEmpty()) {
            return response()->json(['error' => 'Invoice has no line items'], 422);
        }

        DB::beginTransaction();

        try {
            // Validate stock availability with row-level locks to prevent overselling
            $stockErrors = [];
            foreach ($lines as $line) {
                $inventory = DB::table('inventory')
                    ->where('id', $line->product_id)
                    ->where('org_id', $orgId)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory) {
                    throw new \Exception("Product ID {$line->product_id} not found in inventory");
                }

                if (! in_array($inventory->unit, ['Service', 'Hour'])) {
                    $available = (int) $inventory->qty_on_hand;
                    if ($line->qty > $available) {
                        $stockErrors[] = "Insufficient stock for \"{$inventory->name}\": requested {$line->qty}, available {$available}";
                    }
                }
            }

            if (! empty($stockErrors)) {
                DB::rollBack();

                return response()->json([
                    'error' => 'Insufficient stock',
                    'message' => $stockErrors[0],
                    'stock_errors' => $stockErrors,
                ], 422);
            }

            // Get org-wide low stock threshold once (used in alert check below)
            $globalThreshold = DB::table('org_settings')
                ->where('org_id', $orgId)
                ->value('default_low_stock_threshold') ?? 0;

            // Deduct inventory for each line item (rows already locked above)
            foreach ($lines as $line) {
                // Re-read with lock held to get current qty
                $inventory = DB::table('inventory')
                    ->where('id', $line->product_id)
                    ->where('org_id', $orgId)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory) {
                    throw new \Exception("Product ID {$line->product_id} not found in inventory");
                }

                // Skip stock deduction for service-type items
                if (in_array($inventory->unit, ['Service', 'Hour'])) {
                    continue;
                }

                $qtyBefore = $inventory->qty_on_hand;
                $qtyChanged = -$line->qty; // Negative for deduction
                $qtyAfter = $qtyBefore + $qtyChanged;

                // Update inventory quantity
                DB::table('inventory')
                    ->where('id', $line->product_id)
                    ->update([
                        'qty_on_hand' => $qtyAfter,
                        'updated_at' => now(),
                    ]);

                // Record inventory movement
                DB::table('inventory_movements')->insert([
                    'org_id' => $orgId,
                    'inventory_id' => $line->product_id,
                    'user_id' => $userId,
                    'reference_type' => 'invoice',
                    'reference_id' => $id,
                    'quantity_before' => $qtyBefore,
                    'quantity_changed' => $qtyChanged,
                    'quantity_after' => $qtyAfter,
                    'reason' => "Invoice #{$invoice->invoice_number} finalized - sold {$line->qty} units",
                    'metadata' => json_encode([
                        'invoice_id' => $id,
                        'invoice_number' => $invoice->invoice_number,
                        'line_id' => $line->id,
                        'unit_price' => $line->final_price,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Check if stock dropped to or below effective reorder level
                // Uses item's own reorder_level if set, otherwise the org-wide global threshold
                $inventoryModel = Inventory::find($line->product_id);
                if ($inventoryModel) {
                    $effectiveThreshold = $inventoryModel->getEffectiveReorderLevel($globalThreshold);
                    if ($effectiveThreshold > 0 && $qtyAfter <= $effectiveThreshold) {
                        LowStockDetected::dispatch($inventoryModel, $qtyAfter);
                    }
                }
            }

            // Determine if the invoice is already overdue at finalization
            $finalStatus = 'unpaid';
            $isOverdue = false;

            if ($invoice->due_date && Carbon::parse($invoice->due_date)->lt(Carbon::today())) {
                $finalStatus = 'overdue';
                $isOverdue = true;
            }

            // Update invoice status
            DB::table('invoices')
                ->where('id', $id)
                ->update([
                    'status' => $finalStatus,
                    'updated_at' => now(),
                ]);

            DB::commit();

            // Dispatch overdue alert if already past due
            if ($isOverdue) {
                $daysOverdue = (int) Carbon::parse($invoice->due_date)->diffInDays(Carbon::today(), false);
                $overdueInvoice = DB::table('invoices')
                    ->join('clients', 'invoices.client_id', '=', 'clients.id')
                    ->select('invoices.*', 'clients.name as client_name', 'clients.email as client_email')
                    ->where('invoices.id', $id)
                    ->first();
                InvoiceOverdueDetected::dispatch($overdueInvoice, $orgId, $daysOverdue);
            }

            return response()->json([
                'id' => $id,
                'status' => $finalStatus,
                'finalized_at' => now()->toISOString(),
                'inventory_updated' => true,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Invoice finalization failed', ['invoice_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'error' => 'Failed to finalize invoice. Please try again.',
            ], 500);
        }
    }

    /**
     * Mark an invoice as paid
     *
     * Changes status from 'unpaid' to 'paid' and records payment date.
     * Only unpaid invoices can be marked as paid.
     *
     * @param  Request  $request  HTTP request with optional payment_date
     * @param  int  $id  Invoice ID
     * @return JsonResponse Confirmation of payment with new status
     */
    public function markPaid(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        // Get the invoice
        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Only unpaid or overdue invoices can be marked as paid
        if (! in_array($invoice->status, ['unpaid', 'overdue'])) {
            return response()->json([
                'error' => 'Only unpaid or overdue invoices can be marked as paid',
            ], 422);
        }

        // Update invoice status to paid
        $paymentDate = $request->input('payment_date', now()->toDateString());

        DB::table('invoices')
            ->where('id', $id)
            ->update([
                'status' => 'paid',
                'paid_at' => $paymentDate,
                'updated_at' => now(),
            ]);

        return response()->json([
            'id' => $id,
            'status' => 'paid',
            'paid_at' => $paymentDate,
            'message' => 'Invoice marked as paid',
        ]);
    }

    /**
     * Display the specified invoice with line items
     *
     * @param  int  $id  Invoice ID
     * @return JsonResponse Invoice details with lines
     */
    public function show(int $id): JsonResponse
    {
        $orgId = request()->attributes->get('org_id');

        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Get invoice lines with product information
        $lines = DB::table('invoice_lines')
            ->where('invoice_id', $id)
            ->get();

        // Calculate effective status based on actual due date
        if (in_array($invoice->status, ['unpaid', 'overdue']) &&
            $invoice->due_date &&
            now()->startOfDay()->gt($invoice->due_date)) {
            $invoice->effective_status = 'overdue';
        } else if ($invoice->status === 'overdue') {
            // DB status is 'overdue' but due date was extended — treat as unpaid
            $invoice->effective_status = 'unpaid';
        } else {
            $invoice->effective_status = $invoice->status;
        }

        // Return invoice with lines
        $invoiceData = (array) $invoice;
        $invoiceData['lines'] = $lines;

        // Include tagged users info (multi-user)
        $ids = json_decode($invoice->tagged_user_ids ?? '[]', true) ?: [];
        if (!empty($ids)) {
            $invoiceData['tagged_users'] = DB::table('users')
                ->whereIn('id', $ids)
                ->select('id', 'name', 'email')
                ->get()
                ->all();
        } else {
            $invoiceData['tagged_users'] = [];
        }

        return response()->json($invoiceData);
    }

    /**
     * Update the specified invoice
     *
     * @param  Request  $request  HTTP request with updated data
     * @param  int  $id  Invoice ID
     * @return JsonResponse Updated invoice confirmation
     */
    public function update(Request $request, int $id, InvoiceCalcService $calc): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $orgSettings = $request->attributes->get('org_settings');

        // Get the existing invoice
        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Paid invoices cannot be edited (except assignment/notes)
        $isAssignOnly = !$request->has('lines') && !$request->has('status')
            && ($request->has('tagged_user_ids') || $request->has('internal_note'));
        if ($invoice->status === 'paid' && !$isAssignOnly) {
            return response()->json(['error' => 'Paid invoices cannot be edited'], 422);
        }

        // Validate input - support both simple status updates and full line item updates
        $data = $request->validate([
            'status' => 'sometimes|in:draft,final,cancelled',
            'lines' => 'sometimes|array|min:1',
            'lines.*.product_id' => 'required_with:lines|integer|exists:inventory,id',
            'lines.*.qty' => 'required_with:lines|integer|min:1',
            'lines.*.catalog_price' => 'required_with:lines|numeric|min:0',
            'lines.*.final_price' => 'required_with:lines|numeric|min:0',
            'lines.*.line_discount_type' => 'nullable|in:amount,percent',
            'lines.*.line_discount_value' => 'nullable|numeric|min:0',
            'lines.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'tagged_user_ids' => 'sometimes|nullable|array',
            'tagged_user_ids.*' => 'integer|exists:users,id',
            'internal_note' => 'sometimes|nullable|string|max:2000',
        ]);

        // If lines are provided, update them and recalculate totals
        if (isset($data['lines'])) {
            // Validate stock availability for each line item
            $stockErrors = [];
            foreach ($data['lines'] as $line) {
                $inventory = DB::table('inventory')
                    ->where('id', $line['product_id'])
                    ->where('org_id', $orgId)
                    ->first();

                if ($inventory && ! in_array($inventory->unit, ['Service', 'Hour'])) {
                    $available = (int) $inventory->qty_on_hand;
                    if ($line['qty'] > $available) {
                        $stockErrors[] = "Insufficient stock for \"{$inventory->name}\": requested {$line['qty']}, available {$available}";
                    }
                }
            }

            if (! empty($stockErrors)) {
                return response()->json([
                    'error' => 'Insufficient stock',
                    'message' => $stockErrors[0],
                    'stock_errors' => $stockErrors,
                ], 422);
            }

            // Calculate new totals
            $totals = $calc->compute($data['lines'], [
                'mode' => $orgSettings->default_pricing_mode ?? 'flex',
                'invoice_discount' => ['type' => 'amount', 'value' => 0],
            ]);

            if ($totals['grand_total'] <= 0) {
                return response()->json([
                    'error' => 'Invalid total',
                    'message' => 'Invoice grand total must be greater than zero. Check your discounts.',
                ], 422);
            }

            // Recalculate and update lines atomically
            DB::beginTransaction();

            try {
                // Delete existing lines
                DB::table('invoice_lines')
                    ->where('invoice_id', $id)
                    ->delete();

                // Insert new lines
                foreach ($data['lines'] as $line) {
                    DB::table('invoice_lines')->insert([
                        'invoice_id' => $id,
                        'product_id' => $line['product_id'],
                        'qty' => $line['qty'],
                        'catalog_price' => $line['catalog_price'],
                        'final_price' => $line['final_price'],
                        'line_discount_type' => $line['line_discount_type'] ?? 'amount',
                        'line_discount_value' => $line['line_discount_value'] ?? 0,
                        'tax_rate' => $line['tax_rate'] ?? 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Update invoice totals
                DB::table('invoices')
                    ->where('id', $id)
                    ->update([
                        'subtotal' => $totals['subtotal'],
                        'discount_total' => $totals['discount_total'],
                        'tax_total' => $totals['tax_total'],
                        'grand_total' => $totals['grand_total'],
                        'has_manual_pricing' => $totals['has_manual_pricing'],
                        'updated_at' => now(),
                    ]);

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();

                return response()->json([
                    'error' => 'Failed to update invoice lines',
                    'message' => 'An error occurred while updating the invoice. Please try again.',
                ], 500);
            }
        }

        // If status update only
        if (isset($data['status']) && ! isset($data['lines'])) {
            DB::table('invoices')
                ->where('id', $id)
                ->update(['status' => $data['status'], 'updated_at' => now()]);
        }

        // Only the user who assigned can edit assignment/note
        if (($request->has('tagged_user_ids') || $request->has('internal_note'))
            && $invoice->assigned_by
            && $invoice->assigned_by != $request->user()->id) {
            return response()->json(['error' => 'Only the user who assigned this invoice can edit the assignment.'], 403);
        }

        // Update tagged users and/or internal note
        $tagFields = [];
        if (array_key_exists('tagged_user_ids', $data)) {
            $tagFields['tagged_user_ids'] = !empty($data['tagged_user_ids'])
                ? json_encode(array_map('intval', $data['tagged_user_ids']))
                : null;
            // Track who assigned — set on first assignment, clear if unassigned
            if (!empty($data['tagged_user_ids'])) {
                $tagFields['assigned_by'] = $invoice->assigned_by ?? $request->user()->id;
            } else {
                $tagFields['assigned_by'] = null;
            }
        }
        if (array_key_exists('internal_note', $data)) {
            $tagFields['internal_note'] = $data['internal_note'];
        }
        if (!empty($tagFields)) {
            $tagFields['updated_at'] = now();
            DB::table('invoices')->where('id', $id)->update($tagFields);

            // Notify newly tagged users (only users not previously tagged)
            if (array_key_exists('tagged_user_ids', $data)) {
                $oldIds = json_decode($invoice->tagged_user_ids ?? '[]', true) ?: [];
                $newIds = $data['tagged_user_ids'] ?? [];
                $addedIds = array_diff($newIds, $oldIds);

                if (!empty($addedIds)) {
                    try {
                        $inv = DB::table('invoices')->where('id', $id)->first();
                        foreach ($addedIds as $taggedId) {
                            $taggedUser = \App\Models\User::find($taggedId);
                            if ($taggedUser) {
                                $taggedUser->notify(new \App\Notifications\InvoiceTaggedNotification(
                                    $inv,
                                    $request->user(),
                                    $data['internal_note'] ?? $inv->internal_note ?? null
                                ));
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to send invoice tag notification: ' . $e->getMessage());
                    }
                }
            }
        }

        // Return updated invoice with lines
        return $this->show($id);
    }

    /**
     * Remove the specified invoice
     *
     * @param  int  $id  Invoice ID
     * @return JsonResponse Deletion confirmation
     */
    public function destroy(int $id): JsonResponse
    {
        $orgId = request()->attributes->get('org_id');

        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['success' => false, 'error' => 'Invoice not found'], 404);
        }

        // Prevent deletion of paid or finalized invoices to preserve audit trail
        if (in_array($invoice->status, ['paid', 'unpaid', 'overdue'])) {
            return response()->json([
                'success' => false,
                'error' => 'Finalized or paid invoices cannot be deleted. Only draft invoices can be removed.',
            ], 422);
        }

        DB::table('invoice_lines')->where('invoice_id', $id)->delete();
        DB::table('invoices')->where('id', $id)->where('org_id', $orgId)->delete();

        return response()->json(['success' => true, 'id' => $id, 'deleted' => true]);
    }

    /**
     * Download invoice as PDF
     *
     * GET /api/invoices/{id}/pdf
     *
     * @param  int  $id  Invoice ID
     * @param  InvoicePdfService  $pdfService  PDF generation service
     * @return \Illuminate\Http\Response PDF download response
     */
    public function downloadPdf(int $id, InvoicePdfService $pdfService)
    {
        $orgId = request()->attributes->get('org_id');

        try {
            $invoice = DB::table('invoices')
                ->where('id', $id)
                ->where('org_id', $orgId)
                ->first();

            if (! $invoice) {
                return response()->json(['error' => 'Invoice not found'], 404);
            }

            $pdf = $pdfService->generatePdf($id, $orgId);
            $filename = $pdfService->getFilename($invoice);

            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Log::error('PDF generation failed', ['invoice_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to generate PDF. Please try again.',
            ], 500);
        }
    }

    /**
     * Preview invoice as PDF (inline view, not download)
     *
     * GET /api/invoices/{id}/pdf/preview
     *
     * @param  int  $id  Invoice ID
     * @param  InvoicePdfService  $pdfService  PDF generation service
     * @return \Illuminate\Http\Response PDF stream response
     */
    public function previewPdf(int $id, InvoicePdfService $pdfService)
    {
        $orgId = request()->attributes->get('org_id');

        try {
            $invoice = DB::table('invoices')
                ->where('id', $id)
                ->where('org_id', $orgId)
                ->first();

            if (! $invoice) {
                return response()->json(['error' => 'Invoice not found'], 404);
            }

            $pdf = $pdfService->generatePdf($id, $orgId);

            return $pdf->stream($pdfService->getFilename($invoice));

        } catch (\Exception $e) {
            \Log::error('PDF preview failed', ['invoice_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to generate PDF. Please try again.',
            ], 500);
        }
    }

    /**
     * Send invoice via email with PDF attachment
     *
     * POST /api/invoices/{id}/email
     *
     * @param  int  $id  Invoice ID
     * @param  Request  $request  HTTP request with optional email overrides
     * @param  InvoiceEmailService  $emailService  Email service
     * @return JsonResponse Success/failure response
     */
    public function sendEmail(int $id, Request $request, InvoiceEmailService $emailService): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        // Validate optional overrides
        $options = $request->validate([
            'to' => 'nullable|email',
            'cc' => 'nullable|email',
            'bcc' => 'nullable|email',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:5000',
        ]);

        $result = $emailService->sendInvoice($id, $orgId, $options);

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 400);
    }

    /**
     * Update due date for finalized/overdue invoices
     *
     * PUT /api/invoices/{id}/due-date
     *
     * @param  Request  $request
     * @param  int  $id  Invoice ID
     * @return JsonResponse
     */
    public function updateDueDate(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('org_id', $orgId)
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Only draft, unpaid or overdue invoices can have due date updated
        if (! in_array($invoice->status, ['draft', 'unpaid', 'overdue'])) {
            return response()->json(['error' => 'Due date can only be updated on draft, unpaid or overdue invoices'], 422);
        }

        $validated = $request->validate([
            'due_date' => 'required|date',
        ]);

        $dueDate = $validated['due_date'];

        // Draft invoices: just update the due date without changing status
        if ($invoice->status === 'draft') {
            DB::table('invoices')
                ->where('id', $id)
                ->update([
                    'due_date' => $dueDate,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'id' => $id,
                'due_date' => $dueDate,
                'effective_status' => 'draft',
                'message' => 'Due date updated successfully',
            ]);
        }

        // Calculate new effective status and update DB status accordingly
        $effectiveStatus = 'unpaid';
        $newDbStatus = 'unpaid';
        if (now()->startOfDay()->gt($dueDate)) {
            $effectiveStatus = 'overdue';
            $newDbStatus = 'overdue';
        }

        DB::table('invoices')
            ->where('id', $id)
            ->update([
                'due_date' => $dueDate,
                'status' => $newDbStatus,
                'updated_at' => now(),
            ]);

        return response()->json([
            'id' => $id,
            'due_date' => $dueDate,
            'effective_status' => $effectiveStatus,
            'message' => 'Due date updated successfully',
        ]);
    }

    /**
     * Preview email content before sending
     *
     * GET /api/invoices/{id}/email/preview
     *
     * @param  int  $id  Invoice ID
     * @param  InvoiceEmailService  $emailService  Email service
     * @return JsonResponse Email preview data
     */
    public function previewEmail(int $id, InvoiceEmailService $emailService): JsonResponse
    {
        $orgId = request()->attributes->get('org_id');

        $result = $emailService->previewEmail($id, $orgId);

        if ($result['success']) {
            return response()->json($result['data']);
        }

        return response()->json(['error' => $result['message']], 400);
    }
}
