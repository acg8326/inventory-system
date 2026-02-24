<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceLine extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'invoice_id',
        'product_id',
        'qty',
        'catalog_price',
        'final_price',
        'line_discount_type',
        'line_discount_value',
        'tax_rate'
    ];
    
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'catalog_price' => 'decimal:2',
            'final_price' => 'decimal:2',
            'line_discount_value' => 'decimal:2',
            'tax_rate' => 'decimal:2',
        ];
    }
    
    // Relationship: InvoiceLine belongs to an invoice
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
    
    // Relationship: InvoiceLine belongs to a product (inventory item)
    public function product()
    {
        return $this->belongsTo(Inventory::class, 'product_id');
    }

    // Alias for product() — used by InvoiceStockHandler
    public function inventory()
    {
        return $this->belongsTo(Inventory::class, 'product_id');
    }
    
    // Business logic: Calculate line total before tax
    public function lineTotal()
    {
        return $this->qty * $this->final_price;
    }
    
    // Business logic: Calculate tax amount for this line
    public function taxAmount()
    {
        return $this->lineTotal() * ($this->tax_rate / 100);
    }
    
    // Business logic: Calculate discount amount
    public function discountAmount()
    {
        if ($this->line_discount_type === 'percent') {
            return ($this->qty * $this->catalog_price) * ($this->line_discount_value / 100);
        }
        return $this->line_discount_value;
    }
    
    // Business logic: Calculate final price after discount
    public function calculateFinalPrice()
    {
        $discountAmount = $this->discountAmount();
        if ($this->line_discount_type === 'percent') {
            $this->final_price = $this->catalog_price * (1 - ($this->line_discount_value / 100));
        } else {
            $this->final_price = $this->catalog_price - ($discountAmount / $this->qty);
        }
        return $this->final_price;
    }
}
