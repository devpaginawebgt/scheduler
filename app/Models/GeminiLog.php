<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeminiLog extends Model
{
    protected $fillable = [
        'chatwoot_conversation_id',
        'model',
        'categoria',
        'input_tokens',
        'output_tokens',
        'duration_ms',
        'success',
        'error',
    ];

    protected $casts = [
        'success' => 'boolean',
    ];
}
