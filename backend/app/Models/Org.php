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
        'trial_used_at',
        'paid_until',
        'payment_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'date',
            'trial_used_at' => 'datetime',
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

    // Relationship: Org has many payments
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    
    // Relationship: Org has many service usage logs
    public function serviceUsageLogs()
    {
        return $this->hasMany(ServiceUsageLog::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Helpers
    |--------------------------------------------------------------------------
    */

    public function isTrialing(): bool
    {
        return $this->subscription_status === 'trial'
            && $this->trial_ends_at
            && $this->trial_ends_at->isFuture();
    }

    public function isSubscriptionActive(): bool
    {
        if ($this->subscription_status === 'active') {
            return !$this->paid_until || $this->paid_until->isFuture();
        }
        return $this->isTrialing();
    }

    public function isSubscriptionExpired(): bool
    {
        if ($this->subscription_status === 'trial' && $this->trial_ends_at) {
            return $this->trial_ends_at->isPast();
        }
        return in_array($this->subscription_status, ['expired', 'cancelled']);
    }

    public function daysRemaining(): ?int
    {
        if ($this->subscription_status === 'trial' && $this->trial_ends_at) {
            return max(0, now()->diffInDays($this->trial_ends_at, false));
        }
        if ($this->subscription_status === 'active' && $this->paid_until) {
            return max(0, now()->diffInDays($this->paid_until, false));
        }
        return null;
    }

    public function lastPayment()
    {
        return $this->payments()->where('status', 'paid')->latest('paid_at')->first();
    }
}
