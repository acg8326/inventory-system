<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;

/**
 * Invoice PDF Service
 * 
 * Generates PDF invoices with professional formatting and template customization.
 */
class InvoicePdfService
{
    /**
     * Default template configurations
     */
    protected array $defaultTemplates = [
        'classic' => [
            'primary_color' => '#1a365d',
            'secondary_color' => '#2d3748',
            'accent_color' => '#3182ce',
            'font_family' => 'DejaVu Sans, Arial, sans-serif',
            'header_bg' => '#ffffff',
            'table_style' => 'bordered',
            'show_logo' => true,
        ],
        'modern' => [
            'primary_color' => '#6366f1',
            'secondary_color' => '#4f46e5',
            'accent_color' => '#818cf8',
            'font_family' => 'DejaVu Sans, Arial, sans-serif',
            'header_bg' => '#f8fafc',
            'table_style' => 'minimal',
            'show_logo' => true,
        ],
    ];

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
        // Increase execution time for PDF generation
        set_time_limit(120);
        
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
        
        // Get active template
        $activeTemplateId = $orgSettings->invoice_template ?? 'classic';
        $templateConfig = $this->getTemplateConfig($orgId, $activeTemplateId);
        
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
        
        // Format payment terms
        $termsLabel = $this->getTermsLabel($invoice->terms ?? 'net_30');
        
        // Convert logo to base64 for PDF embedding
        $logoBase64 = null;
        if (isset($org->logo_path) && $org->logo_path) {
            $logoBase64 = $this->getLogoAsBase64FromPath($org->logo_path);
        }
        
        // Prepare data for PDF template
        $data = [
            'invoice' => $invoice,
            'client' => $client,
            'org' => $org,
            'org_settings' => $orgSettings,
            'lines' => $enrichedLines,
            'template' => $templateConfig,
            'terms_label' => $termsLabel,
            'logo_base64' => $logoBase64,
            'generated_at' => now()->format('F j, Y g:i A'),
        ];
        
        // Generate PDF using view with optimized options
        $pdf = Pdf::loadView('pdf.invoice', $data);
        $pdf->setPaper('A4', 'portrait');
        
        // Disable remote resources to prevent timeout on external URLs
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isHtml5ParserEnabled', true);
        
        return $pdf;
    }
    
    /**
     * Convert logo path (from public disk) to base64 data URI for PDF embedding
     * 
     * @param string $logoPath Relative path on public disk (e.g., "logos/2/file.png")
     * @return string|null Base64 data URI or null if failed
     */
    protected function getLogoAsBase64FromPath(string $logoPath): ?string
    {
        try {
            $localPath = storage_path('app/public/' . $logoPath);
            
            if (file_exists($localPath)) {
                $imageData = \file_get_contents($localPath);
                $mimeType = \mime_content_type($localPath);
                return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
            }
            
            return null;
        } catch (\Exception $e) {
            \Log::warning('Failed to load logo for PDF from path: ' . $e->getMessage(), ['path' => $logoPath]);
            return null;
        }
    }

    /**
     * Convert logo URL to base64 data URI for PDF embedding (legacy)
     * 
     * @param string $url Logo URL (can be external URL or local path)
     * @return string|null Base64 data URI or null if failed
     */
    protected function getLogoAsBase64(string $url): ?string
    {
        try {
            // Extract path from full URL (e.g., http://localhost:8000/storage/logos/1/file.png)
            $parsedUrl = parse_url($url);
            $path = $parsedUrl['path'] ?? '';
            
            $localPath = null;
            
            // Check if it's a storage path (/storage/...)
            if (str_starts_with($path, '/storage/')) {
                $storagePath = str_replace('/storage/', '', $path);
                $localPath = storage_path('app/public/' . $storagePath);
            }
            // Check if it's a local file path in public/images
            elseif (str_starts_with($path, '/images/')) {
                $localPath = public_path($path);
            }
            // Check if it's a full local path
            elseif (file_exists($url)) {
                $localPath = $url;
            }
            
            if ($localPath && file_exists($localPath)) {
                // Convert to base64 directly (no resizing since GD may not be available)
                $imageData = \file_get_contents($localPath);
                $mimeType = \mime_content_type($localPath);
                return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
            }
            
            return null;
        } catch (\Exception $e) {
            \Log::warning('Failed to load logo for PDF: ' . $e->getMessage(), ['url' => $url]);
            return null;
        }
    }
    
    /**
     * Resize image and convert to base64
     * 
     * @param string $path Local file path
     * @param int $maxWidth Maximum width in pixels
     * @return string|null Base64 data URI
     */
    protected function resizeAndConvertToBase64(string $path, int $maxWidth): ?string
    {
        try {
            $mimeType = \mime_content_type($path);
            
            // Create image resource based on type
            switch ($mimeType) {
                case 'image/png':
                    $image = @\imagecreatefrompng($path);
                    break;
                case 'image/jpeg':
                case 'image/jpg':
                    $image = @\imagecreatefromjpeg($path);
                    break;
                case 'image/gif':
                    $image = @\imagecreatefromgif($path);
                    break;
                case 'image/webp':
                    $image = @\imagecreatefromwebp($path);
                    break;
                default:
                    // For unsupported types, just return the raw file
                    $imageData = \file_get_contents($path);
                    return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
            }
            
            if (!$image) {
                // Fallback to raw file if image creation fails
                $imageData = \file_get_contents($path);
                return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
            }
            
            // Get original dimensions
            $origWidth = \imagesx($image);
            $origHeight = \imagesy($image);
            
            // Calculate new dimensions (only resize if larger than maxWidth)
            if ($origWidth > $maxWidth) {
                $ratio = $maxWidth / $origWidth;
                $newWidth = $maxWidth;
                $newHeight = (int)($origHeight * $ratio);
            } else {
                $newWidth = $origWidth;
                $newHeight = $origHeight;
            }
            
            // Create resized image
            $resized = \imagecreatetruecolor($newWidth, $newHeight);
            
            // Preserve transparency for PNG
            if ($mimeType === 'image/png') {
                \imagealphablending($resized, false);
                \imagesavealpha($resized, true);
                $transparent = \imagecolorallocatealpha($resized, 0, 0, 0, 127);
                \imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            }
            
            // Resize
            \imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
            
            // Convert to base64
            \ob_start();
            if ($mimeType === 'image/png') {
                \imagepng($resized, null, 6); // Compression level 6
            } else {
                \imagejpeg($resized, null, 80); // Quality 80
                $mimeType = 'image/jpeg';
            }
            $imageData = \ob_get_clean();
            
            // Clean up
            \imagedestroy($image);
            \imagedestroy($resized);
            
            return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
            
        } catch (\Exception $e) {
            \Log::warning('Failed to resize logo: ' . $e->getMessage());
            // Fallback to raw file
            $imageData = \file_get_contents($path);
            $mimeType = \mime_content_type($path);
            return 'data:' . $mimeType . ';base64,' . \base64_encode($imageData);
        }
    }
    
    /**
     * Get template configuration for an organization
     */
    protected function getTemplateConfig(int $orgId, string $templateId): array
    {
        // Start with defaults
        $config = $this->defaultTemplates[$templateId] ?? $this->defaultTemplates['classic'];
        
        // Get saved customizations
        $saved = DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->where('template_id', $templateId)
            ->first();
        
        if ($saved && $saved->config) {
            $savedConfig = json_decode($saved->config, true);
            if ($savedConfig) {
                $config = array_merge($config, $savedConfig);
            }
        }
        
        return $config;
    }
    
    /**
     * Get human-readable payment terms label
     */
    protected function getTermsLabel(?string $terms): string
    {
        return match($terms) {
            'due_on_receipt' => 'Due on Receipt',
            'net_7' => 'Net 7 Days',
            'net_15' => 'Net 15 Days',
            'net_30' => 'Net 30 Days',
            'net_60' => 'Net 60 Days',
            'custom' => 'Custom Terms',
            default => 'Net 30 Days',
        };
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
        $invoiceNum = $invoice->invoice_number ?? ('INV-' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT));
        $date = date('Ymd', strtotime($invoice->created_at));
        return "{$invoiceNum}-{$date}.pdf";
    }
}
