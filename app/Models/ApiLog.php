<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $fillable = [
        'service',
        'type',
        'chatwoot_conversation_id',
        'phone',
        'status_code',
        'success',
        'payload',
        'response_body',
        'error',
    ];

    protected $casts = [
        'success' => 'boolean',
        'payload' => 'array',
        'response_body' => 'array',
    ];
}
