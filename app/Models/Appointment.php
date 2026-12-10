<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    protected $fillable = [
        'chatwoot_conversation_id',
        'phone',
        'name',
        'company',
        'email',
        'notes',
        'scheduled_at',
        'status',
        'meet_url',
        'calendar_event_id',
        'confirmed_at',
        'attended_at',
        'reminder_24h_sent_at',
        'reminder_2h_sent_at',
        'post_meeting_sent_at',
        'no_show_follow_up_sent_at',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'id', 'appointment_id');
    }

    public function botConversation(): HasOne
    {
        return $this->hasOne(BotConversation::class, 'chatwoot_conversation_id', 'chatwoot_conversation_id');
    }

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'attended_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_2h_sent_at' => 'datetime',
            'post_meeting_sent_at' => 'datetime',
            'no_show_follow_up_sent_at' => 'datetime',
        ];
    }
}
