<?php

namespace App\Jobs;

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

    private const MAX_BOT_MSGS = 10;

    private const INFO_MESSAGE = <<<'TEXT'
Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.

¿Te gustaría agendar una reunión para conocer más sobre cómo implementarlo en tu empresa?
TEXT;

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
            $chatwoot->handoff($this->chatwootConvId, 'Mensaje demasiado largo');
            $conversation->update(['state' => 'handoff']);

            return;
        }

        $botMsgCount = $conversation->messages()->where('role', 'bot')->count();

        if ($botMsgCount >= self::MAX_BOT_MSGS) {
            $chatwoot->send($this->chatwootConvId, 'Para dar seguimiento a tu solicitud, te comunicaré con uno de nuestros agentes.');
            $chatwoot->handoff($this->chatwootConvId, 'Límite de mensajes alcanzado');
            $conversation->update(['state' => 'handoff']);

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
                'stage_id'        => $stageId,
                'whatsapp_name'   => $this->name,
                'phone'           => $this->phone,
                'source'          => $conversation->origin,
            ]);
        }

        BotMessage::create([
            'bot_conversation_id' => $conversation->id,
            'role' => 'user',
            'text' => $this->text,
        ]);

        $history = $conversation->messages()
            ->latest()
            ->limit(self::HISTORY_MAX)
            ->get()
            ->reverse()
            ->map(fn (BotMessage $m) => ['role' => $m->role, 'text' => $m->text])
            ->values()
            ->all();

        $result = $gemini->classify($history, $this->firstNameOnly($this->name), $conversation->origin ?? '');
        $categoria = $result['categoria'];
        $mensaje = $result['mensaje'];

        $savedText = $mensaje;

        if ($categoria === 'agente') {
            $chatwoot->send($this->chatwootConvId, $mensaje);
            $chatwoot->handoff($this->chatwootConvId);
            $conversation->update(['state' => 'handoff']);
        } elseif ($categoria === 'agendar') {
            $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone);
        } elseif ($categoria === 'saludo') {
            $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone, $mensaje);
        } elseif ($categoria === 'informacion') {
            $chatwoot->send($this->chatwootConvId, self::INFO_MESSAGE);
            $savedText = self::INFO_MESSAGE;
            $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone);
        } else {
            // identificacion, desconocido
            $chatwoot->send($this->chatwootConvId, $mensaje);
            $chatwoot->sendFlowButton($this->chatwootConvId, $this->phone);
        }

        BotMessage::create([
            'bot_conversation_id' => $conversation->id,
            'role' => 'bot',
            'text' => $savedText,
            'category' => $categoria,
        ]);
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
