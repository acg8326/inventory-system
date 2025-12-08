<?php

namespace App\Services;

/**
 * Invoice Calculation Service
 * 
 * This service handles all invoice calculation logic including:
 * - Line item calculations with quantities and prices
 * - Line-level discounts (amount or percentage)
 * - Tax calculations per line item
 * - Invoice-level discounts
 * - Final totals and grand total computation
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class InvoiceCalcService
{
    /**
     * Compute invoice totals from line items and apply discounts
     * 
     * This method processes an array of invoice line items and calculates:
     * - Subtotal from all line items
     * - Total discount amount (line discounts + invoice discount)
     * - Total tax amount
     * - Grand total (subtotal - discounts + taxes)
     * - Manual pricing detection flag
     * 
     * @param array $lines Array of line items with product_id, qty, catalog_price, final_price, etc.
     * @param array $options Calculation options including mode and invoice_discount
     * @return array Computed totals including subtotal, discount_total, tax_total, grand_total
     */
    public function compute(array $lines, array $options = []): array
    {
        // Default calculation mode (flex allows manual pricing, fixed uses catalog prices only)
        $mode = $options['mode'] ?? 'flex';
        
        // Default invoice-level discount
        $invoiceDiscount = $options['invoice_discount'] ?? ['type' => 'amount', 'value' => 0];
        
        // Initialize totals
        $subtotal = 0;
        $totalLineDiscounts = 0;
        $totalTax = 0;
        $hasManualPricing = false;
        
        // Process each line item
        foreach ($lines as $line) {
            // Extract line item data with defaults
            $qty = (int) ($line['qty'] ?? 1);
            $catalogPrice = (float) ($line['catalog_price'] ?? 0);
            $finalPrice = (float) ($line['final_price'] ?? $catalogPrice);
            $lineDiscountType = $line['line_discount_type'] ?? 'amount';
            $lineDiscountValue = (float) ($line['line_discount_value'] ?? 0);
            $taxRate = (float) ($line['tax_rate'] ?? 0);
            
            // Calculate base line total (quantity × final price)
            $lineTotal = $qty * $finalPrice;
            
            // Apply line-level discount
            $lineDiscountAmount = $this->calculateDiscount($lineTotal, $lineDiscountType, $lineDiscountValue);
            $lineTotalAfterDiscount = $lineTotal - $lineDiscountAmount;
            
            // Calculate tax on discounted amount
            $lineTax = $lineTotalAfterDiscount * ($taxRate / 100);
            
            // Detect manual pricing (final price differs from catalog price)
            if (abs($finalPrice - $catalogPrice) > 0.01) {
                $hasManualPricing = true;
            }
            
            // Accumulate totals
            $subtotal += $lineTotal;
            $totalLineDiscounts += $lineDiscountAmount;
            $totalTax += $lineTax;
        }
        
        // Calculate invoice-level discount on subtotal after line discounts
        $subtotalAfterLineDiscounts = $subtotal - $totalLineDiscounts;
        $invoiceDiscountAmount = $this->calculateDiscount(
            $subtotalAfterLineDiscounts, 
            $invoiceDiscount['type'], 
            $invoiceDiscount['value']
        );
        
        // Calculate final totals
        $totalDiscounts = $totalLineDiscounts + $invoiceDiscountAmount;
        $grandTotal = $subtotal - $totalDiscounts + $totalTax;
        
        return [
            'subtotal' => round($subtotal, 2),                    // Total before discounts and taxes
            'discount_total' => round($totalDiscounts, 2),        // Total discount amount
            'tax_total' => round($totalTax, 2),                   // Total tax amount
            'grand_total' => round($grandTotal, 2),               // Final amount to pay
            'has_manual_pricing' => $hasManualPricing,            // Flag for pricing customization
            'line_discount_total' => round($totalLineDiscounts, 2), // Line-level discounts only
            'invoice_discount_total' => round($invoiceDiscountAmount, 2) // Invoice-level discount only
        ];
    }
    
    /**
     * Calculate discount amount based on type and value
     * 
     * Supports two discount types:
     * - 'amount': Fixed dollar amount discount
     * - 'percent': Percentage-based discount
     * 
     * @param float $amount Base amount to apply discount to
     * @param string $type Discount type ('amount' or 'percent')
     * @param float $value Discount value (dollar amount or percentage)
     * @return float Calculated discount amount
     */
    private function calculateDiscount(float $amount, string $type, float $value): float
    {
        if ($value <= 0) {
            return 0;
        }
        
        switch ($type) {
            case 'percent':
                // Percentage discount: amount × (percentage / 100)
                return $amount * ($value / 100);
                
            case 'amount':
            default:
                // Fixed amount discount, but never more than the base amount
                return min($value, $amount);
        }
    }
    
    /**
     * Validate line item data structure
     * 
     * Ensures each line item has required fields and valid data types
     * 
     * @param array $lines Array of line items to validate
     * @return bool True if all line items are valid
     * @throws \InvalidArgumentException If validation fails
     */
    public function validateLines(array $lines): bool
    {
        foreach ($lines as $index => $line) {
            // Check required fields
            $required = ['product_id', 'qty', 'catalog_price', 'final_price'];
            foreach ($required as $field) {
                if (!isset($line[$field])) {
                    throw new \InvalidArgumentException("Line item {$index} missing required field: {$field}");
                }
            }
            
            // Validate numeric values
            if ($line['qty'] < 1) {
                throw new \InvalidArgumentException("Line item {$index} quantity must be at least 1");
            }
            
            if ($line['catalog_price'] < 0 || $line['final_price'] < 0) {
                throw new \InvalidArgumentException("Line item {$index} prices cannot be negative");
            }
        }
        
        return true;
    }
    
    /**
     * Get calculation summary for debugging/logging
     * 
     * Provides detailed breakdown of calculation steps for transparency
     * 
     * @param array $lines Line items used in calculation
     * @param array $totals Computed totals from calculate method
     * @return array Detailed calculation breakdown
     */
    public function getCalculationSummary(array $lines, array $totals): array
    {
        return [
            'line_count' => count($lines),
            'calculation_mode' => 'standard',
            'has_manual_pricing' => $totals['has_manual_pricing'],
            'breakdown' => [
                'subtotal' => $totals['subtotal'],
                'line_discounts' => $totals['line_discount_total'],
                'invoice_discount' => $totals['invoice_discount_total'],
                'total_discounts' => $totals['discount_total'],
                'taxes' => $totals['tax_total'],
                'grand_total' => $totals['grand_total']
            ],
            'calculated_at' => now()->toISOString()
        ];
    }
}