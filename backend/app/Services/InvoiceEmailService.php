<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Services\InvoicePdfService;
use Exception;

/**
 * Invoice Email Service
 * 
 * Handles sending invoices via email with PDF attachment.
 */
class InvoiceEmailService
{
    protected InvoicePdfService $pdfService;
    
    public function __construct(InvoicePdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }
    
    /**
     * Send invoice to client via email
     * 
     * @param int $invoiceId Invoice ID
     * @param int $orgId Organization ID
     * @param array $options Optional overrides (to, cc, bcc, subject, message)
     * @return array Result with success status and message
     */
    public function sendInvoice(int $invoiceId, int $orgId, array $options = []): array
    {
        try {
            // Get invoice
            $invoice = DB::table('invoices')
                ->where('id', $invoiceId)
                ->where('org_id', $orgId)
                ->first();
            
            if (!$invoice) {
                return [
                    'success' => false,
                    'message' => 'Invoice not found'
                ];
            }
            
            // Get client
            $client = DB::table('clients')
                ->where('id', $invoice->client_id)
                ->first();
            
            if (!$client || !$client->email) {
                return [
                    'success' => false,
                    'message' => 'Client email not found'
                ];
            }
            
            // Get organization
            $org = DB::table('orgs')
                ->where('id', $orgId)
                ->first();
            
            // Get organization settings
            $orgSettings = DB::table('org_settings')
                ->where('org_id', $orgId)
                ->first();
            
            // Prepare email details
            $to = $options['to'] ?? $client->email;
            $cc = $options['cc'] ?? null;
            $bcc = $options['bcc'] ?? null;
            
            $subject = $options['subject'] ?? $this->getDefaultSubject($invoice, $org);
            $body = $options['message'] ?? $this->getDefaultBody($invoice, $client, $org, $orgSettings);
            
            // Generate PDF
            $pdf = $this->pdfService->generatePdf($invoiceId, $orgId);
            $pdfContent = $pdf->output();
            $filename = $this->pdfService->getFilename($invoice);
            
            // Send email - use config defaults since org_settings doesn't have email fields
            $fromEmail = config('mail.from.address');
            $fromName = $org->name ?? config('mail.from.name');
            
            Mail::send([], [], function ($message) use ($to, $cc, $bcc, $subject, $body, $pdfContent, $filename, $fromEmail, $fromName) {
                $message->to($to)
                    ->from($fromEmail, $fromName)
                    ->subject($subject)
                    ->html($body)
                    ->attachData($pdfContent, $filename, [
                        'mime' => 'application/pdf',
                    ]);
                
                if ($cc) {
                    $message->cc($cc);
                }
                
                if ($bcc) {
                    $message->bcc($bcc);
                }
            });
            
            // Update invoice status if it was draft
            if ($invoice->status === 'draft') {
                DB::table('invoices')
                    ->where('id', $invoiceId)
                    ->update([
                        'status' => 'sent',
                        'updated_at' => now()
                    ]);
            }
            
            // Log email sent
            DB::table('invoice_email_log')->insert([
                'invoice_id' => $invoiceId,
                'org_id' => $orgId,
                'recipient_email' => $to,
                'subject' => $subject,
                'sent_at' => now(),
                'created_at' => now()
            ]);
            
            return [
                'success' => true,
                'message' => "Invoice sent successfully to {$to}"
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get default email subject
     */
    protected function getDefaultSubject(object $invoice, ?object $org): string
    {
        $orgName = $org->name ?? 'Our Company';
        $invoiceNumber = str_pad($invoice->id, 6, '0', STR_PAD_LEFT);
        
        return "Invoice #{$invoiceNumber} from {$orgName}";
    }
    
    /**
     * Get default email body (HTML)
     */
    protected function getDefaultBody(object $invoice, object $client, ?object $org, ?object $orgSettings): string
    {
        $orgName = $org->name ?? 'Our Company';
        $clientName = $client->name ?? 'Valued Customer';
        $invoiceNumber = str_pad($invoice->id, 6, '0', STR_PAD_LEFT);
        $total = number_format($invoice->grand_total ?? 0, 2);
        $dueDate = isset($invoice->due_date) && $invoice->due_date ? date('F j, Y', strtotime($invoice->due_date)) : 'Upon receipt';
        
        $brandColor = '#ff6b5f';
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, sans-serif;">
    <table role="presentation" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 40px 20px;">
                <table role="presentation" style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: {$brandColor}; padding: 30px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 24px;">{$orgName}</h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 30px;">
                            <p style="margin: 0 0 20px; color: #333; font-size: 16px;">
                                Dear {$clientName},
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #666; font-size: 14px; line-height: 1.6;">
                                Please find attached your invoice <strong>#{$invoiceNumber}</strong> from {$orgName}.
                            </p>
                            
                            <!-- Invoice Summary Box -->
                            <table role="presentation" style="width: 100%; background: #f8f9fa; border-radius: 8px; margin: 25px 0;">
                                <tr>
                                    <td style="padding: 25px;">
                                        <table role="presentation" style="width: 100%;">
                                            <tr>
                                                <td style="padding: 8px 0; color: #666; font-size: 14px;">Invoice Number:</td>
                                                <td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;"><strong>#{$invoiceNumber}</strong></td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 8px 0; color: #666; font-size: 14px;">Due Date:</td>
                                                <td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;"><strong>{$dueDate}</strong></td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 15px 0 0; border-top: 2px solid #ddd; color: #333; font-size: 18px;"><strong>Total Amount:</strong></td>
                                                <td style="padding: 15px 0 0; border-top: 2px solid #ddd; color: {$brandColor}; font-size: 24px; text-align: right;"><strong>\${$total}</strong></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="margin: 0 0 20px; color: #666; font-size: 14px; line-height: 1.6;">
                                Please review the attached PDF for full details. If you have any questions about this invoice, please don't hesitate to contact us.
                            </p>
                            
                            <p style="margin: 30px 0 0; color: #666; font-size: 14px;">
                                Thank you for your business!
                            </p>
                            
                            <p style="margin: 15px 0 0; color: #333; font-size: 14px;">
                                Best regards,<br>
                                <strong>{$orgName}</strong>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 20px 30px; text-align: center; border-top: 1px solid #eee;">
                            <p style="margin: 0; color: #999; font-size: 12px;">
                                This invoice was sent from <span style="color: {$brandColor}; font-weight: bold;">GoSevia</span>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
    
    /**
     * Preview email (returns HTML without sending)
     */
    public function previewEmail(int $invoiceId, int $orgId): array
    {
        try {
            $invoice = DB::table('invoices')
                ->where('id', $invoiceId)
                ->where('org_id', $orgId)
                ->first();
            
            if (!$invoice) {
                return ['success' => false, 'message' => 'Invoice not found'];
            }
            
            $client = DB::table('clients')
                ->where('id', $invoice->client_id)
                ->first();
            
            $org = DB::table('orgs')
                ->where('id', $orgId)
                ->first();
            
            $orgSettings = DB::table('org_settings')
                ->where('org_id', $orgId)
                ->first();
            
            return [
                'success' => true,
                'data' => [
                    'to' => $client->email ?? '',
                    'subject' => $this->getDefaultSubject($invoice, $org),
                    'body' => $this->getDefaultBody($invoice, $client, $org, $orgSettings)
                ]
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
