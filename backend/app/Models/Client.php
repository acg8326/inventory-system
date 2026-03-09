<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'org_id',
        'name',
        'email', 
        'phone',
        'notes'
    ];
    
    // Relationship: Client belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }
    
    // Relationship: Client has many invoices
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
    
    // Relationship: Client has many service usage logs
    public function serviceUsageLogs()
    {
        return $this->hasMany(ServiceUsageLog::class);
    }
    
    // Business logic: Get outstanding balance
    public function outstandingBalance()
    {
        return $this->invoices()
            ->whereIn('status', ['unpaid', 'overdue'])
            ->sum('grand_total');
    }
    
    // Business logic: Get total paid amount
    public function totalPaid()
    {
        return $this->invoices()
            ->where('status', 'paid')
            ->sum('grand_total');
    }
    
    // Scope: Clients by organization
    public function scopeByOrg($query, $orgId)
    {
        return $query->where('org_id', $orgId);
    }
}
