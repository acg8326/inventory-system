<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;

/**
 * Invoice PDF Service
 * 
 * Generates PDF invoices with professional formatting.
 */
class InvoicePdfService
{
    /**
     * Generate PDF for an invoice
     * 
     * @param int $invoiceId Invoice ID
     * @param int $orgId Organization ID
     * @return \Barryvdh\DomPDF\PDF
     * @throws Exception
     */
    public function generatePdf(int $invoiceId, int $orgId)
    {
        // Get invoice with related data
        $invoice = DB::table('invoices')
            ->where('id', $invoiceId)
            ->where('org_id', $orgId)
            ->first();
        
        if (!$invoice) {
            throw new Exception('Invoice not found');
        }
        
        // Get client info
        $client = DB::table('clients')
            ->where('id', $invoice->client_id)
            ->first();
        
        // Get organization info
        $org = DB::table('orgs')
            ->where('id', $orgId)
            ->first();
        
        // Get organization settings
        $orgSettings = DB::table('org_settings')
            ->where('org_id', $orgId)
            ->first();
        
        // Get invoice lines
        $lines = DB::table('invoice_lines')
            ->where('invoice_id', $invoiceId)
            ->get();
        
        // Enrich lines with product info
        $enrichedLines = [];
        foreach ($lines as $line) {
            $product = DB::table('inventory')
                ->where('id', $line->product_id)
                ->first();
            
            $enrichedLines[] = [
                'product_name' => $product ? $product->name : 'Unknown Product',
                'product_sku' => $product ? $product->sku : '',
                'quantity' => $line->qty,
                'unit_price' => $line->final_price,
                'line_total' => $line->qty * $line->final_price,
                'discount' => $line->line_discount_value ?? 0,
                'tax_rate' => $line->tax_rate ?? 0,
            ];
        }
        
        // Prepare data for PDF template
        $data = [
            'invoice' => $invoice,
            'client' => $client,
            'org' => $org,
            'org_settings' => $orgSettings,
            'lines' => $enrichedLines,
            'generated_at' => now()->format('F j, Y g:i A'),
        ];
        
        // Generate PDF using view
        $pdf = Pdf::loadView('pdf.invoice', $data);
        $pdf->setPaper('A4', 'portrait');
        
        return $pdf;
    }
    
    /**
     * Get PDF as base64 string (for email attachment)
     * 
     * @param int $invoiceId Invoice ID
     * @param int $orgId Organization ID
     * @return string Base64 encoded PDF
     */
    public function getPdfBase64(int $invoiceId, int $orgId): string
    {
        $pdf = $this->generatePdf($invoiceId, $orgId);
        return base64_encode($pdf->output());
    }
    
    /**
     * Get PDF filename
     * 
     * @param object $invoice Invoice object
     * @return string Filename
     */
    public function getFilename(object $invoice): string
    {
        $date = date('Ymd', strtotime($invoice->created_at));
        return "Invoice-{$invoice->id}-{$date}.pdf";
    }
}
