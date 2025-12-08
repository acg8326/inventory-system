<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceAudit extends Model
{
    use HasFactory;
    
    protected $table = 'invoice_audit';
    
    protected $fillable = [
        'invoice_id',
        'user_id',
        'field_changed',
        'old_value',
        'new_value'
    ];
    
    // Relationship: InvoiceAudit belongs to an invoice
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
    
    // Relationship: InvoiceAudit belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    // Static method to log changes
    public static function logChange($invoiceId, $userId, $field, $oldValue, $newValue)
    {
        return static::create([
            'invoice_id' => $invoiceId,
            'user_id' => $userId,
            'field_changed' => $field,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ]);
    }
}
