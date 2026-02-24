<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\OrgSetting;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;

/**
 * Invoice Stock Handler
 * 
 * Handles stock deduction and restoration for invoice-based inventory operations.
 * Manages the relationship between invoice status changes and inventory levels.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class InvoiceStockHandler
{
    protected $stockService;
    
    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    /**
     * Process stock deduction when invoice is finalized
     * 
     * @param Invoice $invoice
     * @return bool
     * @throws \Exception
     */
    public function processInvoiceFinalization($invoice)
    {
        // Get organization settings to check deduction timing
        $orgSettings = OrgSetting::where('org_id', $invoice->org_id)->first();
        
        // Only skip deduction if org explicitly uses a non-invoice inventory mode (e.g. usage-based)
        if ($orgSettings && $orgSettings->inventory_mode && !$orgSettings->isInvoiceBasedInventory()) {
            return true; // Skip stock deduction for usage-based organizations
        }
        
        // Check if we should deduct stock based on timing configuration
        if ($orgSettings && $orgSettings->inventory_mode) {
            $deductionTiming = $orgSettings->getStockDeductionTiming();
            if ($deductionTiming !== 'final' && $invoice->status !== $deductionTiming) {
                return true; // Not the right time to deduct stock
            }
        }
        
        // Get invoice lines
        $invoiceLines = InvoiceLine::where('invoice_id', $invoice->id)->get();
        
        if ($invoiceLines->isEmpty()) {
            return true; // No lines to process
        }
        
        // Process each line item
        foreach ($invoiceLines as $line) {
            try {
                $this->stockService->deductStock(
                    $line->product_id,
                    $line->qty,
                    'invoice',
                    $invoice->id,
                    "Invoice #{$invoice->id} finalized",
                    [
                        'invoice_id' => $invoice->id,
                        'client_id' => $invoice->client_id,
                        'line_id' => $line->id,
                        'product_name' => $line->inventory->name ?? 'Unknown',
                        'unit_price' => $line->final_price
                    ]
                );
            } catch (\Exception $e) {
                // Log error but continue processing other lines
                \Log::error("Failed to deduct stock for invoice line", [
                    'invoice_id' => $invoice->id,
                    'line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'quantity' => $line->qty,
                    'error' => $e->getMessage()
                ]);
                
                // Re-throw exception to halt the invoice finalization
                $productName = $line->inventory ? $line->inventory->name : 'product';
                throw new \Exception("Failed to deduct stock for {$productName}: " . $e->getMessage());
            }
        }
        
        return true;
    }
    
    /**
     * Process stock restoration when invoice is cancelled
     * 
     * @param Invoice $invoice
     * @return bool
     * @throws \Exception
     */
    public function processInvoiceCancellation($invoice)
    {
        // Get organization settings
        $orgSettings = OrgSetting::where('org_id', $invoice->org_id)->first();
        
        // Check if stock restoration is allowed
        if (!$orgSettings || !$orgSettings->canRestoreStock()) {
            return false; // Stock restoration not allowed
        }
        
        // Check if invoice can be cancelled (time limits, status restrictions)
        if (!$this->canCancelInvoice($invoice, $orgSettings)) {
            throw new \Exception("Invoice cannot be cancelled due to organizational restrictions");
        }
        
        // Only restore stock if it was previously deducted
        if (!$this->wasStockDeducted($invoice)) {
            return true; // No stock was deducted, nothing to restore
        }
        
        // Get invoice lines
        $invoiceLines = InvoiceLine::where('invoice_id', $invoice->id)->get();
        
        // Restore stock for each line item
        foreach ($invoiceLines as $line) {
            try {
                $this->stockService->addStock(
                    $line->product_id,
                    $line->qty,
                    'invoice_cancellation',
                    $invoice->id,
                    "Invoice #{$invoice->id} cancelled - stock restored",
                    [
                        'invoice_id' => $invoice->id,
                        'client_id' => $invoice->client_id,
                        'line_id' => $line->id,
                        'product_name' => $line->inventory->name ?? 'Unknown',
                        'original_status' => $invoice->status
                    ]
                );
            } catch (\Exception $e) {
                \Log::error("Failed to restore stock for cancelled invoice line", [
                    'invoice_id' => $invoice->id,
                    'line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'quantity' => $line->qty,
                    'error' => $e->getMessage()
                ]);
                
                $productName = $line->inventory ? $line->inventory->name : 'product';
                throw new \Exception("Failed to restore stock for {$productName}: " . $e->getMessage());
            }
        }
        
        return true;
    }
    
    /**
     * Check if invoice can be cancelled based on organizational rules
     * 
     * @param Invoice $invoice
     * @param OrgSetting $orgSettings
     * @return bool
     */
    public function canCancelInvoice($invoice, $orgSettings = null)
    {
        if (!$orgSettings) {
            $orgSettings = OrgSetting::where('org_id', $invoice->org_id)->first();
        }
        
        if (!$orgSettings) {
            return false;
        }
        
        // Check status-based restrictions
        if ($orgSettings->requiresVoidApproval() && $invoice->status === 'paid') {
            return false; // Paid invoices require approval
        }
        
        // Check time-based restrictions
        if ($orgSettings->void_time_limit_hours > 0) {
            $invoiceAge = $invoice->created_at->diffInHours(now());
            if ($invoiceAge > $orgSettings->void_time_limit_hours) {
                return false; // Too old to cancel
            }
        }
        
        // Check allowed statuses
        $allowedStatuses = ['draft', 'final', 'sent'];
        if (!in_array($invoice->status, $allowedStatuses)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Check if stock was deducted for this invoice
     * 
     * @param Invoice $invoice
     * @return bool
     */
    protected function wasStockDeducted($invoice)
    {
        $stockMovements = \App\Models\InventoryMovement::where('reference_type', 'invoice')
            ->where('reference_id', $invoice->id)
            ->where('quantity_changed', '<', 0) // Negative means deduction
            ->exists();
            
        return $stockMovements;
    }
    
    /**
     * Validate stock availability before finalizing invoice
     * 
     * @param Invoice $invoice
     * @return array Validation results
     */
    public function validateStockForInvoice($invoice)
    {
        $results = [
            'valid' => true,
            'errors' => [],
            'warnings' => []
        ];
        
        $invoiceLines = InvoiceLine::where('invoice_id', $invoice->id)->with('inventory')->get();
        
        foreach ($invoiceLines as $line) {
            if (!$line->inventory) {
                $results['errors'][] = "Product not found for line item";
                $results['valid'] = false;
                continue;
            }
            
            if (!$this->stockService->hasSufficientStock($line->product_id, $line->qty)) {
                $available = $this->stockService->getCurrentStock($line->product_id);
                $results['errors'][] = "Insufficient stock for {$line->inventory->name}. Available: {$available}, Required: {$line->qty}";
                $results['valid'] = false;
            }
            
            // Check if finalizing will trigger low stock
            $remainingStock = $this->stockService->getCurrentStock($line->product_id) - $line->qty;
            $threshold = $line->inventory->low_stock_threshold ?? $line->inventory->reorder_level;
            
            if ($remainingStock <= $threshold) {
                $results['warnings'][] = "Finalizing will trigger low stock alert for {$line->inventory->name}";
            }
        }
        
        return $results;
    }
    
    /**
     * Get stock impact summary for invoice
     * 
     * @param Invoice $invoice
     * @return array
     */
    public function getStockImpactSummary($invoice)
    {
        $invoiceLines = InvoiceLine::where('invoice_id', $invoice->id)->with('inventory')->get();
        $summary = [];
        
        foreach ($invoiceLines as $line) {
            if ($line->inventory) {
                $currentStock = $this->stockService->getCurrentStock($line->product_id);
                $afterDeduction = $currentStock - $line->qty;
                
                $summary[] = [
                    'product_id' => $line->product_id,
                    'product_name' => $line->inventory->name,
                    'quantity_to_deduct' => $line->qty,
                    'current_stock' => $currentStock,
                    'stock_after_deduction' => max(0, $afterDeduction),
                    'sufficient_stock' => $currentStock >= $line->qty,
                    'will_trigger_low_stock' => $afterDeduction <= ($line->inventory->low_stock_threshold ?? $line->inventory->reorder_level)
                ];
            }
        }
        
        return $summary;
    }
}