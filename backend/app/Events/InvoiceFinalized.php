<?php

namespace App\Events;

use App\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after an invoice transitions from draft → final.
 *
 * Listeners handle stock deduction (via InvoiceStockHandler)
 * and any downstream notifications.
 */
class InvoiceFinalized
{
    use Dispatchable, SerializesModels;

    public Invoice $invoice;
    public int $userId;

    public function __construct(Invoice $invoice, int $userId)
    {
        $this->invoice = $invoice;
        $this->userId = $userId;
    }
}
