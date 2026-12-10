<?php

namespace App\Models;

use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'phone',
        'conversation_id',
        'stage_id',
        'appointment_id',
        'quote_sent_at',
        'quote_no_reply_at',
        'quote_no_reply_sent_at',
        'resolved_at',
        'archived_at',
        'name',
        'company',
        'email',
        'messages',
        'business',
        'source',
    ];

    protected $casts = [
        'quote_sent_at' => 'datetime',
        'quote_no_reply_at' => 'datetime',
        'quote_no_reply_sent_at' => 'datetime',
        'resolved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(BotConversation::class, 'conversation_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LeadLog::class);
    }

    public function archive(string $comment): void
    {
        $this->update(['archived_at' => now()]);

        LeadLog::create([
            'lead_id' => $this->id,
            'action' => 'archived',
            'comment' => $comment,
        ]);
    }

    public function unarchive(string $comment): void
    {
        $this->update(['archived_at' => null]);

        LeadLog::create([
            'lead_id' => $this->id,
            'action' => 'unarchived',
            'comment' => $comment,
        ]);
    }

    public function firstName(): string
    {
        $first = explode(' ', trim($this->name))[0] ?? '';

        return preg_match('/^\p{L}/u', $first) ? $first : $this->name;
    }
}
