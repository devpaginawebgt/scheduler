<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\Lead;
use App\Models\Stage;
use App\Services\ChatwootApiService;
use App\Services\GeminiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessChatwootMessageJob implements ShouldQueue
{
    use Queueable;

    private const HISTORY_MAX = 12;

    private const MAX_MSG_LEN = 600;

    private const MAX_BOT_MSGS = 12;

    private const BUTTON_AGENDAR_DEMO = 'Agendar demo';

    private const BUTTON_CAMBIAR_HORARIO = 'Cambiar horario';

    private const BUTTON_ESCRIBIR_MANANA = 'Sí, escríbeme mañana';

    private const BUTTON_CONFIRMAR_DEMO = 'Sí, me conecto';

    private const BUTTON_ENTRAR_A_DEMO = 'Entrar a la demo';

    private const SOURCES = [
        'Hola, vi su anuncio y quiero saber cómo responder más rápido en WhatsApp.' => 'meta_ad',
        'Hola, vengo de la página y quiero agendar una demo de PWG Responde.' => 'landing_demo',
        'Hola, ya vi la página y tengo una pregunta' => 'landing_question',
        'Hola, quiero información sobre los precios de PWG Responde.' => 'landing_price',
    ];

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

        if (mb_strlen($this->text) > self::MAX_MSG_LEN) {
            $chatwoot->send($this->chatwootConvId, 'Para continuar ayudándote con tu solicitud, te pondré en contacto con uno de nuestros agentes.');
            $handoffNote = $this->buildHandoffNote($conversation);
            $chatwoot->send($this->chatwootConvId, $handoffNote, private: true);
            BotMessage::create(['bot_conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $handoffNote, 'category' => 'private']);
            $chatwoot->handoff($this->chatwootConvId, 'Mensaje demasiado largo');
            $conversation->update(['state' => 'handoff']);

            return;
        }

        $botMsgCount = $conversation->messages()->where('role', 'bot')->count();

        if ($botMsgCount >= self::MAX_BOT_MSGS) {
            $chatwoot->send($this->chatwootConvId, 'Para dar seguimiento a tu solicitud, te comunicaré con uno de nuestros agentes.');
            $handoffNote = $this->buildHandoffNote($conversation);
            $chatwoot->send($this->chatwootConvId, $handoffNote, private: true);
            BotMessage::create(['bot_conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $handoffNote, 'category' => 'private']);
            $chatwoot->handoff($this->chatwootConvId, 'Límite de mensajes alcanzado');
            $conversation->update(['state' => 'handoff']);

            return;
        }

        if ($this->handleButtonReply($conversation, $chatwoot)) {
            return;
        }

        if (! $conversation->origin) {
            $detected = self::SOURCES[$this->text] ?? null;
            if ($detected) {
                $conversation->update(['origin' => $detected]);
            }
        }

        if (! Lead::where('conversation_id', $conversation->id)->exists()) {
            $stageId = Stage::where('name', 'Nueva')->value('id');
            Lead::create([
                'conversation_id' => $conversation->id,
                'stage_id' => $stageId,
                'name' => $this->name ?: 'Usuario',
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
            ->limit(self::HISTORY_MAX)
            ->get()
            ->reverse()
            ->map(fn (BotMessage $m) => ['role' => $m->role, 'text' => $m->text])
            ->values()
            ->all();

        $hasAppointment = $conversation->hasAppointment();
        $result = $gemini->classify($history, $this->firstNameOnly($this->name), $conversation->origin ?? '', $hasAppointment);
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

    private function handleButtonReply(BotConversation $conversation, ChatwootApiService $chatwoot): bool
    {
        $botReply = match ($this->text) {
            self::BUTTON_AGENDAR_DEMO,
            self::BUTTON_CAMBIAR_HORARIO => $this->sendFlowButtonReply($conversation, $chatwoot),
            self::BUTTON_ESCRIBIR_MANANA => $this->saveMessagingConsent($conversation, $chatwoot),
            self::BUTTON_CONFIRMAR_DEMO => $this->saveAppointmentConfirmation($conversation, $chatwoot),
            self::BUTTON_ENTRAR_A_DEMO => $this->sendDemoMeetingInfo($conversation, $chatwoot),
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

        if ($this->text === self::BUTTON_ESCRIBIR_MANANA) {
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

    private function saveMessagingConsent(BotConversation $conversation, ChatwootApiService $chatwoot): string
    {
        $conversation->update([
            'messaging_consent' => true,
            'messaging_consent_at' => now(),
        ]);

        $body = 'Perfecto, te escribo mañana. Mientras tanto, el botón queda disponible si decides agendar antes.';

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
            ? "¡Perfecto! Te esperamos. Aquí tienes el enlace: {$appointment->meet_url}"
            : '¡Perfecto! Te esperamos en la demo.';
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
            ? "¿Todo listo? Aquí tienes el enlace: {$appointment->meet_url}"
            : '¿Todo listo? Accede desde la invitación enviada a tu correo electrónico.';
        $chatwoot->send($conversation->chatwoot_conversation_id, $meetMsg);

        return $meetMsg;
    }

    private function buildHandoffNote(BotConversation $conversation): string
    {
        $appointment = $conversation->appointment;

        if (! $appointment) {
            return 'Demo agendada: No';
        }

        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $lines = ['Demo agendada: Sí'];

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
        $duringHours = $hour >= 8 && $hour < 17;

        if ($hasAppointment) {
            return $duringHours
                ? 'Un agente te responde en unos minutos.'
                : 'Nuestro equipo te escribe mañana a primera hora.';
        }

        return $duringHours
            ? 'Un agente te responde en unos minutos. Mientras tanto, si quieres, deja agendada tu demo.'
            : 'Nuestro equipo te escribe mañana a primera hora. Mientras tanto, ¿quieres dejar agendada tu demo?';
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
