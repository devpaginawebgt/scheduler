<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

class BotConversation extends Model
{
    protected $fillable = [
        'chatwoot_conversation_id',
        'state',
        'phone',
        'name',
        'origin',
        'follow_up_2h_sent_at',
        'follow_up_22h_sent_at',
        'follow_up_3d_sent_at',
        'messaging_consent',
        'messaging_consent_at',
        'unsubscribed_at',
    ];

    protected $casts = [
        'follow_up_2h_sent_at' => 'datetime',
        'follow_up_22h_sent_at' => 'datetime',
        'follow_up_3d_sent_at' => 'datetime',
        'messaging_consent' => 'boolean',
        'messaging_consent_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(BotMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(BotMessage::class)->latestOfMany();
    }

    public function lead(): HasOne
    {
        return $this->hasOne(Lead::class, 'conversation_id');
    }

    public function appointment(): HasOneThrough
    {
        return $this->hasOneThrough(
            Appointment::class,
            Lead::class,
            'conversation_id',
            'id',
            'id',
            'appointment_id',
        );
    }

    public function hasAppointment(): bool
    {
        return $this->relationLoaded('appointment')
            ? $this->appointment !== null
            : $this->appointment()->exists();
    }

    public function lastUserMessageAt(): ?Carbon
    {
        if ($this->relationLoaded('messages')) {
            return $this->messages
                ->where('role', 'user')
                ->sortByDesc('created_at')
                ->first()
                ?->created_at;
        }

        return $this->messages()->where('role', 'user')->latest()->value('created_at');
    }

    public function isHandedOff(): bool
    {
        return $this->state === 'handoff';
    }
}
