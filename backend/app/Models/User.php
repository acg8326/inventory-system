<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'org_id',
        'name', 
        'email',
        'password',
        'role',
        'invitation_token',
        'invitation_sent_at',
        'invitation_accepted_at',
        'invited_by',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    
    // Relationship: User belongs to an organization
    public function org()
    {
        return $this->belongsTo(Org::class);
    }

    // Relationship: User was invited by another user
    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
    
    // Check if user is admin
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
    
    // Check if user is staff
    public function isStaff()
    {
        return $this->role === 'staff';
    }

    // Check if invitation is pending
    public function isPending()
    {
        return $this->status === 'pending';
    }

    // Check if account is activated
    public function isActive()
    {
        return $this->status === 'active';
    }
}
