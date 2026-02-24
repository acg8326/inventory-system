<?php

namespace App\Listeners;

use App\Events\InvoiceFinalized;
use Illuminate\Support\Facades\Log;

/**
 * Handles post-finalization side effects for invoices.
 *
 * Stock deduction is handled directly in InvoiceController::finalize()
 * via InvoiceStockHandler (within the DB transaction). This listener
 * fires AFTER the transaction commits and handles notification/logging.
 */
class HandleInvoiceFinalized
{
    public function handle(InvoiceFinalized $event): void
    {
        $invoice = $event->invoice;

        Log::info("Invoice #{$invoice->invoice_number} finalized", [
            'invoice_id' => $invoice->id,
            'org_id' => $invoice->org_id,
            'user_id' => $event->userId,
            'grand_total' => $invoice->grand_total,
        ]);

        // Future: send invoice notification email to client
        // Future: create audit log entry
    }
}
