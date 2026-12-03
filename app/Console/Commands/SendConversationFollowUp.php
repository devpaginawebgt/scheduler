<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\BotConversation;
use App\Models\BotMessage;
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
        $this->send3dFollowUps($chatwoot);
        $this->send24hReminders($chatwoot);
        $this->send2hReminders($chatwoot);
        $this->sendPostMeetingMessages($chatwoot);
    }

    private function isBusinessHours(): bool
    {
        $hour = now()->hour;

        return $hour >= 8 && $hour < 18;
    }

    private function send2hFollowUps(ChatwootApiService $chatwoot): void
    {
        BotConversation::where('state', 'bot')
            ->whereNull('follow_up_2h_sent_at')
            ->whereNull('unsubscribed_at')
            ->with('appointment', 'messages')
            ->get()
            ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
                && $conv->lastUserMessageAt()?->lt(now()->subHours(2))
            )
            ->each(function (BotConversation $conv) use ($chatwoot): void {
                $nombre = $this->firstName($conv->name);
                $body = $nombre
                    ? "{$nombre}, ¿pudiste ver la página? Si quieres, agendamos 30 minutos con un ingeniero para ver tu caso, o te escribo mañana por si te surge alguna duda."
                    : '¿Pudiste ver la página? Si quieres, agendamos 30 minutos con un ingeniero para ver tu caso, o te escribo mañana por si te surge alguna duda.';

                $lastAt = $conv->lastUserMessageAt();
                if ($lastAt?->gt(now()->subHours(24))) {
                    $chatwoot->sendFollowUp2h($conv->chatwoot_conversation_id, $conv->phone, $body);
                } else {
                    $chatwoot->sendFollowUp22hTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);
                }

                BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $body, 'category' => 'follow_up_2h']);
                $conv->update(['follow_up_2h_sent_at' => now()]);
            });
    }

    private function send22hFollowUps(ChatwootApiService $chatwoot): void
    {
        BotConversation::where('state', 'bot')
            ->whereNull('follow_up_22h_sent_at')
            ->whereNull('unsubscribed_at')
            ->where('messaging_consent', true)
            ->with('appointment', 'messages')
            ->get()
            ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
                && $conv->lastUserMessageAt()?->lt(now()->subHours(22))
            )
            ->each(function (BotConversation $conv) use ($chatwoot): void {
                $nombre = $this->firstName($conv->name);
                $body = $nombre
                    ? "Hola {$nombre}, nos escribiste para ver cómo responder más rápido por WhatsApp. ¿Te quedó alguna duda que te pueda aclarar? Si prefieres, agenda tu demo aquí."
                    : 'Hola, nos escribiste para ver cómo responder más rápido por WhatsApp. ¿Te quedó alguna duda que te pueda aclarar? Si prefieres, agenda tu demo aquí.';

                $lastAt = $conv->lastUserMessageAt();
                if ($lastAt?->gt(now()->subHours(24))) {
                    $chatwoot->sendFlowButton($conv->chatwoot_conversation_id, $conv->phone, $body);
                } else {
                    $chatwoot->sendFollowUp22hTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);
                }

                BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $body, 'category' => 'follow_up_22h']);
                $conv->update(['follow_up_22h_sent_at' => now()]);
            });
    }

    private function send3dFollowUps(ChatwootApiService $chatwoot): void
    {
        BotConversation::where('state', 'bot')
            ->whereNull('follow_up_3d_sent_at')
            ->whereNull('unsubscribed_at')
            ->where('messaging_consent', true)
            ->get()
            ->filter(fn (BotConversation $conv) => ! $conv->hasAppointment()
                && $conv->lastUserMessageAt()?->lt(now()->subDays(3))
            )
            ->each(function (BotConversation $conv) use ($chatwoot): void {
                $nombre = $this->firstName($conv->name);
                $chatwoot->sendFollowUp3dTemplate($conv->chatwoot_conversation_id, $conv->phone, $nombre);
                BotMessage::create(['bot_conversation_id' => $conv->id, 'role' => 'bot', 'text' => $nombre ? "Hola {$nombre}, ¿todavía te interesa saber cómo responder más rápido por WhatsApp?" : 'Hola, ¿todavía te interesa saber cómo responder más rápido por WhatsApp?', 'category' => 'follow_up_3d']);
                $conv->update(['follow_up_3d_sent_at' => now()]);
            });
    }

    private function send24hReminders(ChatwootApiService $chatwoot): void
    {
        $windowStart = now()->addHours(23);
        $windowEnd = now()->addHours(25);

        Appointment::whereNull('reminder_24h_sent_at')
            ->whereNull('confirmed_at')
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->with('botConversation.messages')
            ->get()
            ->filter(fn (Appointment $appt) => $appt->scheduled_at->diffInHours($appt->created_at, true) > 24)
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $hora = $this->formatAppointmentTime($appt);
                $body = $nombre
                    ? "Hola {$nombre}, te recuerdo que mañana tienes tu demo con PWG a las {$hora}."
                    : "Hola, te recuerdo que mañana tienes tu demo con PWG a las {$hora}.";

                $lastAt = $appt->botConversation?->lastUserMessageAt();
                if ($lastAt?->gt(now()->subHours(24))) {
                    $chatwoot->sendReminderButtons($appt->chatwoot_conversation_id, $appt->phone, $body);
                } else {
                    $chatwoot->send24hReminderTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $hora);
                }

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'reminder_24h']);
                }
                $appt->update(['reminder_24h_sent_at' => now()]);
            });
    }

    private function send2hReminders(ChatwootApiService $chatwoot): void
    {
        $windowStart = now()->addHour();
        $windowEnd = now()->addHours(3);

        Appointment::whereNull('reminder_2h_sent_at')
            ->whereNull('confirmed_at')
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->with('botConversation.messages')
            ->get()
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $hora = $this->formatAppointmentTime($appt);
                $body = $nombre
                    ? "Hola {$nombre}, tu demo con PWG empieza en 2 horas, a las {$hora}."
                    : "Hola, tu demo con PWG empieza en 2 horas, a las {$hora}.";

                $lastAt = $appt->botConversation?->lastUserMessageAt();
                if ($lastAt?->gt(now()->subHours(24))) {
                    $chatwoot->sendReminderButtons($appt->chatwoot_conversation_id, $appt->phone, $body, $appt->meet_url);
                } else {
                    $chatwoot->send2hReminderTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $hora, $appt->meet_url ?? '');
                }

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'reminder_2h']);
                }
                $appt->update(['reminder_2h_sent_at' => now()]);
            });
    }

    private function sendPostMeetingMessages(ChatwootApiService $chatwoot): void
    {
        $cutoff = now()->subMinutes(30);

        Appointment::whereNull('post_meeting_sent_at')
            ->where('scheduled_at', '<=', $cutoff)
            ->whereNotNull('attended_at')
            ->with('botConversation.messages')
            ->get()
            ->each(function (Appointment $appt) use ($chatwoot): void {
                $nombre = $this->firstName($appt->name);
                $body = $nombre ? "Gracias por tu tiempo, {$nombre}." : 'Gracias por tu tiempo.';
                if ($appt->email) {
                    $body .= " Te enviaremos la propuesta a {$appt->email}.";
                }

                $lastAt = $appt->botConversation?->lastUserMessageAt();
                if ($lastAt?->gt(now()->subHours(24))) {
                    $chatwoot->send($appt->chatwoot_conversation_id, $body);
                } else {
                    $chatwoot->sendPostMeetingTemplate($appt->chatwoot_conversation_id, $appt->phone, $nombre, $appt->email);
                }

                if ($convId = $appt->botConversation?->id) {
                    BotMessage::create(['bot_conversation_id' => $convId, 'role' => 'bot', 'text' => $body, 'category' => 'post_meeting']);
                }
                $appt->update(['post_meeting_sent_at' => now()]);
            });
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
