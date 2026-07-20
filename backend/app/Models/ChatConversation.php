<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'org_id',
        'user_id',
        'title',
    ];

    // Relationship: a conversation has many messages (ordered oldest first).
    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id');
    }

    // Relationship: conversation belongs to an organization.
    public function org()
    {
        return $this->belongsTo(Org::class);
    }

    // Relationship: conversation belongs to the user who started it.
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
