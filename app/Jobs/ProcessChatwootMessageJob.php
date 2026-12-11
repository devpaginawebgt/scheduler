<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\BotMeta;
use App\Models\Lead;
use App\Models\Stage;
use App\Services\ChatwootApiService;
use App\Services\GeminiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessChatwootMessageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $chatwootConvId,
        private readonly string $text,
        private readonly string $phone,
        private readonly string $name,
    ) {}

    public function handle(GeminiService $gemini, ChatwootApiService $chatwoot): void
    {
        $conversation = BotConversation::firstOrCreate(
            ['chatwoot_conversation_id' => $this->chatwootConvId],
            ['phone' => $this->phone, 'name' => $this->name, 'state' => 'bot'],
        );

        if ($conversation->isHandedOff()) {
            return;
        }

        if (mb_strlen($this->text) > (int) BotMeta::get('bot_max_msg_len', 600)) {
            $chatwoot->send($this->chatwootConvId, BotMeta::get('msg_too_long'));
            $handoffNote = $this->buildHandoffNote($conversation);
            $chatwoot->send($this->chatwootConvId, $handoffNote, private: true);
            BotMessage::create(['bot_conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $handoffNote, 'category' => 'private']);
            $chatwoot->handoff($this->chatwootConvId, 'Mensaje demasiado largo');
            $conversation->update(['state' => 'handoff']);

            return;
        }

        $botMsgCount = $conversation->messages()->where('role', 'bot')->count();

        if ($botMsgCount >= (int) BotMeta::get('bot_max_bot_msgs', 12)) {
            $chatwoot->send($this->chatwootConvId, BotMeta::get('msg_limit_reached'));
            $handoffNote = $this->buildHandoffNote($conversation);
            $chatwoot->send($this->chatwootConvId, $handoffNote, private: true);
            BotMessage::create(['bot_conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $handoffNote, 'category' => 'private']);
            $chatwoot->handoff($this->chatwootConvId, 'Límite de mensajes alcanzado');
            $conversation->update(['state' => 'handoff']);

            return;
        }

        $buttonKey = $this->resolveButtonKey();

        if ($this->handleButtonReply($buttonKey, $conversation, $chatwoot)) {
            return;
        }

        if (! $conversation->origin) {
            $detected = $this->resolveSourceOrigin();
            if ($detected) {
                $conversation->update(['origin' => $detected]);
            }
        }

        if (! Lead::where('conversation_id', $conversation->id)->exists()) {
            $stageId = Stage::where('name', 'Nueva')->value('id');
            Lead::create([
                'conversation_id' => $conversation->id,
                'stage_id' => $stageId,
                'name' => $this->name ?: BotMeta::get('bot_default_lead_name', 'Usuario'),
                'phone' => $this->phone,
                'source' => $conversation->origin,
            ]);
        }

        BotMessage::create([
            'bot_conversation_id' => $conversation->id,
            'role' => 'user',
            'text' => $this->text,
        ]);

        $conversation->update([
            'follow_up_2h_sent_at' => null,
            'follow_up_22h_sent_at' => null,
            'follow_up_3d_sent_at' => null,
        ]);

        $history = $conversation->messages()
            ->latest()
            ->limit((int) BotMeta::get('bot_history_max', 12))
            ->get()
            ->reverse()
            ->map(fn (BotMessage $m) => ['role' => $m->role, 'text' => $m->text])
            ->values()
            ->all();

        $hasAppointment = $conversation->hasAppointment();
        $result = $gemini->classify($history, $this->firstNameOnly($this->name), $conversation->origin ?? '', $hasAppointment, $this->chatwootConvId);
        $categoria = $result['categoria'];
        $mensaje = $result['mensaje'];

        $savedText = $mensaje;

        if ($categoria === 'agente') {
            $body = "{$mensaje}. {$this->handoffSuffix($hasAppointment)}";
            if ($hasAppointment) {
                $chatwoot->send($this->chatwootConvId, $body);
            } else {
                $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone, $body);
            }
            $handoffNote = $this->buildHandoffNote($conversation);
            $chatwoot->send($this->chatwootConvId, $handoffNote, private: true);
            BotMessage::create(['bot_conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $handoffNote, 'category' => 'private']);
            $chatwoot->handoff($this->chatwootConvId);
            $conversation->update(['state' => 'handoff']);
        } elseif ($categoria === 'desuscribirse') {
            $chatwoot->send($this->chatwootConvId, $mensaje);
            $conversation->update(['unsubscribed_at' => now()]);
        } elseif ($hasAppointment) {
            $chatwoot->send($this->chatwootConvId, $mensaje);
        } else {
            $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone, $mensaje);
        }

        BotMessage::create([
            'bot_conversation_id' => $conversation->id,
            'role' => 'bot',
            'text' => $savedText,
            'category' => $categoria,
        ]);
    }

    /** Returns the bot_meta code (e.g. 'button_agendar_demo') matching the incoming text, or null. */
    private function resolveButtonKey(): ?string
    {
        return BotMeta::allWithPrefix('button_')->flip()->get($this->text);
    }

    /** Returns the origin code (e.g. 'meta_ad') if the incoming text matches a source_ entry, or null. */
    private function resolveSourceOrigin(): ?string
    {
        $match = BotMeta::allWithPrefix('source_')->search($this->text);

        return $match !== false ? substr($match, strlen('source_')) : null;
    }

    private function handleButtonReply(?string $buttonKey, BotConversation $conversation, ChatwootApiService $chatwoot): bool
    {
        $botReply = match ($buttonKey) {
            'button_agendar_demo' => $this->sendFlowButtonReply($conversation, $chatwoot),
            'button_cambiar_horario' => $this->sendRescheduleFlowButton($conversation, $chatwoot),
            'button_escribir_manana' => $this->saveMessagingConsent($conversation, $chatwoot),
            'button_confirmar_demo' => $this->saveAppointmentConfirmation($conversation, $chatwoot),
            'button_entrar_a_demo' => $this->sendDemoMeetingInfo($conversation, $chatwoot),
            default => null,
        };

        if ($botReply === null) {
            return false;
        }

        $conversation->update([
            'follow_up_2h_sent_at' => null,
            'follow_up_22h_sent_at' => null,
            'follow_up_3d_sent_at' => null,
        ]);

        if ($buttonKey === 'button_escribir_manana') {
            BotMessage::create([
                'bot_conversation_id' => $conversation->id,
                'role' => 'bot',
                'text' => "El usuario respondió: {$this->text}",
                'category' => 'private',
            ]);
        } else {
            BotMessage::create([
                'bot_conversation_id' => $conversation->id,
                'role' => 'user',
                'text' => $this->text,
            ]);

            if (is_string($botReply) && $botReply !== '') {
                BotMessage::create([
                    'bot_conversation_id' => $conversation->id,
                    'role' => 'bot',
                    'text' => $botReply,
                    'category' => 'button_reply',
                ]);
            }
        }

        return true;
    }

    private function sendFlowButtonReply(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $chatwoot->sendFlowButton($conversation->chatwoot_conversation_id, $this->phone);

        return '';
    }

    private function sendRescheduleFlowButton(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $prompt = BotMeta::get('msg_reschedule_prompt');
        $chatwoot->sendFlowButton($conversation->chatwoot_conversation_id, $this->phone, $prompt, BotMeta::get('button_reagendar'));

        return $prompt;
    }

    private function saveMessagingConsent(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $conversation->update([
            'messaging_consent' => true,
            'messaging_consent_at' => now(),
        ]);

        $body = BotMeta::get('msg_messaging_consent');

        $chatwoot->sendFlowButton($conversation->chatwoot_conversation_id, $this->phone, $body);

        return $body;
    }

    private function saveAppointmentConfirmation(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $lead = Lead::where('conversation_id', $conversation->id)->whereNotNull('appointment_id')->with('appointment')->first();
        $appointment = $lead?->appointment;

        if (! $appointment instanceof Appointment) {
            return '';
        }

        $appointment->update(['confirmed_at' => now()]);

        $meetMsg = $appointment->meet_url
            ? str_replace('{meet_url}', $appointment->meet_url, BotMeta::get('msg_appointment_confirmed_with_link'))
            : BotMeta::get('msg_appointment_confirmed_no_link');

        $chatwoot->send($conversation->chatwoot_conversation_id, $meetMsg);

        return $meetMsg;
    }

    private function sendDemoMeetingInfo(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $lead = Lead::where('conversation_id', $conversation->id)->whereNotNull('appointment_id')->with('appointment')->first();
        $appointment = $lead?->appointment;

        if (! $appointment instanceof Appointment) {
            return '';
        }

        $meetMsg = $appointment->meet_url
            ? str_replace('{meet_url}', $appointment->meet_url, BotMeta::get('msg_demo_link'))
            : BotMeta::get('msg_demo_no_link');

        $chatwoot->send($conversation->chatwoot_conversation_id, $meetMsg);

        return $meetMsg;
    }

    private function buildHandoffNote(BotConversation $conversation): string
    {
        $appointment = $conversation->appointment;

        if (! $appointment) {
            return 'Reunión agendada: No';
        }

        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $lines = ['Reunión agendada: Sí'];

        if ($appointment->name) {
            $lines[] = "Nombre: {$appointment->name}";
        }
        if ($appointment->company) {
            $lines[] = "Empresa: {$appointment->company}";
        }
        if ($appointment->notes) {
            $lines[] = "Mensajes: {$appointment->notes}";
        }
        if ($appointment->email) {
            $lines[] = "Correo: {$appointment->email}";
        }
        if ($appointment->phone) {
            $lines[] = "Teléfono: {$appointment->phone}";
        }
        if ($appointment->scheduled_at) {
            $lines[] = 'Fecha: '.$appointment->scheduled_at->shiftTimezone($tz)->format('d/m/Y H:i');
        }
        if ($appointment->meet_url) {
            $lines[] = "Meet: {$appointment->meet_url}";
        }

        return implode("\n", $lines);
    }

    private function handoffSuffix(bool $hasAppointment = false): string
    {
        $hour = now()->hour;
        $duringHours = $hour >= (int) BotMeta::get('bot_handoff_hours_start', 8)
            && $hour < (int) BotMeta::get('bot_handoff_hours_end', 17);

        if ($hasAppointment) {
            return $duringHours
                ? BotMeta::get('msg_handoff_during_hours_with_appt')
                : BotMeta::get('msg_handoff_after_hours_with_appt');
        }

        return $duringHours
            ? BotMeta::get('msg_handoff_during_hours_no_appt')
            : BotMeta::get('msg_handoff_after_hours_no_appt');
    }

    private function firstNameOnly(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return '';
        }

        $first = explode(' ', $name)[0];

        // Discard if first token doesn't start with a Unicode letter (e.g. emoji, number)
        if (! preg_match('/^\p{L}/u', $first)) {
            return '';
        }

        return $first;
    }
}
