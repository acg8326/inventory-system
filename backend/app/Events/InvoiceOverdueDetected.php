<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an invoice passes its due date and is still unpaid.
 * Dispatched from CheckOverdueInvoices command (daily) or real-time checks.
 */
class InvoiceOverdueDetected
{
    use Dispatchable, SerializesModels;

    public object $invoice;
    public int $orgId;
    public int $daysOverdue;

    public function __construct(object $invoice, int $orgId, int $daysOverdue)
    {
        $this->invoice = $invoice;
        $this->orgId = $orgId;
        $this->daysOverdue = $daysOverdue;
    }
}
