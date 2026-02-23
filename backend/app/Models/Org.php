<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Org extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'plan',
        'subscription_status',
        'trial_ends_at',
        'paid_until',
        'payment_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'date',
            'paid_until' => 'date',
        ];
    }
    
    // Relationship: Org has many users
    public function users()
    {
        return $this->hasMany(User::class);
    }
    
    // Relationship: Org has one settings
    public function settings()
    {
        return $this->hasOne(OrgSetting::class);
    }
    
    // Relationship: Org has many inventory items
    public function inventory()
    {
        return $this->hasMany(Inventory::class);
    }
    
    // Relationship: Org has many clients
    public function clients()
    {
        return $this->hasMany(Client::class);
    }
    
    // Relationship: Org has many invoices
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
    
    // Relationship: Org has many service usage logs
    public function serviceUsageLogs()
    {
        return $this->hasMany(ServiceUsageLog::class);
    }
}
