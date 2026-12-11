<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\BotMeta;
use App\Models\Lead;
use App\Services\ChatwootApiService;
use Illuminate\Console\Command;

class SendConversationFollowUp extends Command
{
    protected $signature = 'bot:send-follow-up';

    protected $description = 'Sends scheduled follow-up messages to inactive conversations and appointment reminders';

    public function handle(ChatwootApiService $chatwoot): void
    {
        if (! $this->isBusinessHours()) {
            return;
        }

        $this->send2hFollowUps($chatwoot);
        $this->send22hFollowUps($chatwoot);
        // $this->send3dFollowUps($chatwoot);
        $this->send24hReminders($chatwoot);
        $this->send2hReminders($chatwoot);
        $this->sendPostMeetingMessages($chatwoot);
        // $this->sendQuoteNoReplyFollowUps($chatwoot);
    }

    private function isBusinessHours(): bool
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $hour = now($tz)->hour;

        return $hour >= (int) BotMeta::get('follow_up_business_hours_start', 8)
            && $hour < (int) BotMeta::get('follow_up_business_hours_end', 18);
    }

    private function send2hFollowUps(ChatwootApiService $chatwoot): void
    {
        $delayHours = (int) BotMeta::get('follow_up_2h_delay_hours', 2);

        BotConversation::where('state', 'bot')
            ->whereNull('follow_up_2h_sent_at')
            ->whereNull('unsubscribed_at')
            ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
            ->with('appointment', 'messages')
            ->get()
            ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
                && $conv->lastUserMessageAt()?->lt(now()->subHours($delayHours))
            )
            ->each(function (BotConversation $conv) use ($chatwoot): void {
                $nombre = $this->firstName($conv->name);
                $body = $nombre
                    ? str_replace('{nombre}', $nombre, BotMeta::get('follow_up_2h_body_with_name'))
                    : BotMeta::get('follow_up_2h_body_no_name');

                $lastAt = $conv->lastUserMessageAt();
                $lastAt?->gt(now()->subHours(24))
                    ? $chatwoot->sendFollowUp2h($conv->chatwoot_conversation_id, $conv->phone, $body)
                    : $chatwoot->sendFollowUp22hTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);

                BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $body, 'category' => 'follow_up_2h']);
                $conv->update(['follow_up_2h_sent_at' => now()]);
            });
    }

    private function send22hFollowUps(ChatwootApiService $chatwoot): void
    {
        $delayHours = (int) BotMeta::get('follow_up_22h_delay_hours', 22);

        BotConversation::where('state', 'bot')
            ->whereNull('follow_up_22h_sent_at')
            ->whereNull('unsubscribed_at')
            ->where('messaging_consent', true)
            ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
            ->with('appointment', 'messages')
            ->get()
            ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
                && $conv->lastUserMessageAt()?->lt(now()->subHours($delayHours))
            )
            ->each(function (BotConversation $conv) use ($chatwoot): void {
                $nombre = $this->firstName($conv->name);
                $body = $nombre
                    ? str_replace('{nombre}', $nombre, BotMeta::get('follow_up_22h_body_with_name'))
                    : BotMeta::get('follow_up_22h_body_no_name');

                $lastAt = $conv->lastUserMessageAt();
                $lastAt?->gt(now()->subHours(24))
                    ? $chatwoot->sendFlowButton($conv->chatwoot_conversation_id, $conv->phone, $body)
                    : $chatwoot->sendFollowUp22hTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);

                BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $body, 'category' => 'follow_up_22h']);
                $conv->update(['follow_up_22h_sent_at' => now()]);
            });
    }

    private function send3dFollowUps(ChatwootApiService $chatwoot): void
    {
        // $delayDays = (int) BotMeta::get('follow_up_3d_delay_days', 3);

        // BotConversation::where('state', 'bot')
        //     ->whereNull('follow_up_3d_sent_at')
        //     ->whereNull('unsubscribed_at')
        //     ->where('messaging_consent', true)
        //     ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
        //     ->get()
        //     ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
        //         && $conv->lastUserMessageAt()?->lt(now()->subDays($delayDays))
        //     )
        //     ->each(function (BotConversation $conv) use ($chatwoot): void {
        //         $nombre = $this->firstName($conv->name);
        //         $logText = $nombre
        //             ? str_replace('{nombre}', $nombre, BotMeta::get('follow_up_3d_body_with_name'))
        //             : BotMeta::get('follow_up_3d_body_no_name');

        //         $chatwoot->sendFollowUp3dTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);
        //         BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $logText, 'category' => 'follow_up_3d']);
        //         $conv->update(['follow_up_3d_sent_at' => now()]);
        //     });
    }

    private function send24hReminders(ChatwootApiService $chatwoot): void
    {
        $windowStart = now()->addHours((int) BotMeta::get('follow_up_24h_window_start_hours', 23));
        $windowEnd = now()->addHours((int) BotMeta::get('follow_up_24h_window_end_hours', 25));

        Appointment::whereNull('reminder_24h_sent_at')
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
            ->with('botConversation.messages')
            ->get()
            ->filter(fn (Appointment $appt) => $appt->scheduled_at->diffInHours($appt->created_at, true) > 24)
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $hora = $this->formatAppointmentTime($appt);
                $body = $nombre
                    ? str_replace(['{nombre}', '{hora}'], [$nombre, $hora], BotMeta::get('follow_up_24h_reminder_with_name'))
                    : str_replace('{hora}', $hora, BotMeta::get('follow_up_24h_reminder_no_name'));

                $lastAt = $appt->botConversation?->lastUserMessageAt();
                $lastAt?->gt(now()->subHours(24))
                    ? $chatwoot->sendReminderButtons($appt->chatwoot_conversation_id, $appt->phone, $body)
                    : $chatwoot->send24hReminderTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $hora);

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'reminder_24h']);
                }
                $appt->update(['reminder_24h_sent_at' => now()]);
            });
    }

    private function send2hReminders(ChatwootApiService $chatwoot): void
    {
        $windowStart = now()->addHours((int) BotMeta::get('follow_up_2h_window_start_hours', 1));
        $windowEnd = now()->addHours((int) BotMeta::get('follow_up_2h_window_end_hours', 3));

        Appointment::whereNull('reminder_2h_sent_at')
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
            ->with('botConversation.messages')
            ->get()
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $hora = $this->formatAppointmentTime($appt);
                $lastAt = $appt->botConversation?->lastUserMessageAt();

                if ($appt->confirmed_at) {
                    $body = $nombre
                        ? str_replace(['{nombre}', '{hora}'], [$nombre, $hora], BotMeta::get('follow_up_2h_confirmed_reminder_with_name'))
                        : str_replace('{hora}', $hora, BotMeta::get('follow_up_2h_confirmed_reminder_no_name'));

                    $lastAt?->gt(now()->subHours(24))
                        ? $chatwoot->send($appt->chatwoot_conversation_id, $body.($appt->meet_url ? "\n\n{$appt->meet_url}" : ''))
                        : $chatwoot->sendConfirmed2hReminderTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $hora, $appt->meet_url ?? '');
                } else {
                    $body = $nombre
                        ? str_replace(['{nombre}', '{hora}'], [$nombre, $hora], BotMeta::get('follow_up_2h_reminder_with_name'))
                        : str_replace('{hora}', $hora, BotMeta::get('follow_up_2h_reminder_no_name'));

                    $lastAt?->gt(now()->subHours(24))
                        ? $chatwoot->sendReminderButtons($appt->chatwoot_conversation_id, $appt->phone, $body, $appt->meet_url)
                        : $chatwoot->send2hReminderTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $hora, $appt->meet_url ?? '');
                }

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'reminder_2h']);
                }
                $appt->update(['reminder_2h_sent_at' => now()]);
            });
    }

    private function sendPostMeetingMessages(ChatwootApiService $chatwoot): void
    {
        $cutoff = now()->subMinutes((int) BotMeta::get('follow_up_post_meeting_delay_minutes', 30));

        Appointment::whereNull('post_meeting_sent_at')
            ->where('scheduled_at', '<=', $cutoff)
            ->whereNotNull('attended_at')
            ->whereDoesntHave('lead', fn ($q) => $q->whereNotNull('archived_at'))
            ->with('botConversation.messages')
            ->get()
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $body = $nombre
                    ? str_replace('{nombre}', $nombre, BotMeta::get('follow_up_post_meeting_with_name'))
                    : BotMeta::get('follow_up_post_meeting_no_name');

                if ($appt->email) {
                    $body .= str_replace('{email}', $appt->email, BotMeta::get('follow_up_post_meeting_email_suffix'));
                }

                $lastAt = $appt->botConversation?->lastUserMessageAt();
                $lastAt?->gt(now()->subHours(24))
                    ? $chatwoot->send($appt->chatwoot_conversation_id, $body)
                    : $chatwoot->sendPostMeetingTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $appt->email);

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'post_meeting']);
                }
                $appt->update(['post_meeting_sent_at' => now()]);
            });
    }

    private function sendQuoteNoReplyFollowUps(ChatwootApiService $chatwoot): void
    {
        // $delayHours = (int) BotMeta::get('follow_up_quote_no_reply_delay_hours', 2);

        // Lead::whereNotNull('quote_no_reply_at')
        //     ->whereNull('quote_no_reply_sent_at')
        //     ->whereNull('resolved_at')
        //     ->whereNull('archived_at')
        //     ->where('quote_no_reply_at', '<=', now()->subHours($delayHours))
        //     ->with('conversation')
        //     ->get()
        //     ->each(function (Lead $lead) use ($chatwoot): void {
        //         if (! $lead->phone || ! $lead->conversation) {
        //             return;
        //         }

        //         $nombre = $this->firstName($lead->name);
        //         $chatwoot->sendQuoteNoReplyTemplate(
        //             $lead->conversation->chatwoot_conversation_id,
        //             $lead->phone,
        //             $nombre,
        //         );

        //         $lead->update(['quote_no_reply_sent_at' => now()]);
        //     });
    }

    private function formatAppointmentTime(Appointment $appt): string
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');

        return $appt->scheduled_at->shiftTimezone($tz)->format('H:i').' horas';
    }

    private function firstName(?string $name): string
    {
        if (! $name || ! ($first = explode(' ', trim($name))[0] ?? null)) {
            return '';
        }

        return preg_match('/^\p{L}/u', $first) ? $first : '';
    }
}
