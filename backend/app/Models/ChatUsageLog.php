<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatUsageLog extends Model
{
    protected $fillable = [
        'org_id',
        'user_id',
        'conversation_id',
        'model',
        'input_tokens',
        'output_tokens',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }
}
