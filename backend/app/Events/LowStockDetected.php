<?php

namespace App\Events;

use App\Models\Inventory;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an inventory item's qty_on_hand drops at or below its threshold.
 * Dispatched from StockService::triggerLowStockAlert().
 */
class LowStockDetected
{
    use Dispatchable, SerializesModels;

    public Inventory $inventory;
    public int $currentQuantity;

    public function __construct(Inventory $inventory, int $currentQuantity)
    {
        $this->inventory = $inventory;
        $this->currentQuantity = $currentQuantity;
    }
}
