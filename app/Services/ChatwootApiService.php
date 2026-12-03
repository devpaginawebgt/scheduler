<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatwootApiService
{
    private function baseUrl(): string
    {
        $url = rtrim((string) config('chatwoot.url'), '/');
        $accountId = config('chatwoot.account_id');

        return "{$url}/api/v1/accounts/{$accountId}";
    }

    private function headers(): array
    {
        return [
            'api_access_token' => config('chatwoot.bot_token'),
            'Content-Type' => 'application/json',
        ];
    }

    public function send(int $chatwootConvId, string $text, bool $private = false): void
    {
        $response = Http::withHeaders($this->headers())
            ->timeout(10)
            ->post("{$this->baseUrl()}/conversations/{$chatwootConvId}/messages", [
                'content' => $text,
                'message_type' => 'outgoing',
                'private' => $private,
            ]);

        if ($response->failed()) {
            Log::error('ChatwootApiService: failed to send message', [
                'conv_id' => $chatwootConvId,
                'status' => $response->status(),
            ]);
        }
    }

    public function sendFlowButton(int $chatwootConvId, string $recipientPhone, ?string $bodyText = null): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');
        $flowId = config('chatwoot.whatsapp_flow_id');

        $body = $bodyText ?? '¡Perfecto! Agendemos tu reunión. Completa tus datos y selecciona la fecha y hora que te queden mejor.';

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $recipientPhone,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'flow',
                    'body' => ['text' => $body],
                    'action' => [
                        'name' => 'flow',
                        'parameters' => [
                            'flow_message_version' => '3',
                            'flow_token' => 'conv_'.$chatwootConvId,
                            'flow_id' => $flowId,
                            'flow_cta' => 'Agendar demo',
                            'flow_action' => 'data_exchange',
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            Log::error('ChatwootApiService: failed to send flow button via WhatsApp API', [
                'conv_id' => $chatwootConvId,
                'phone' => $recipientPhone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $this->send($chatwootConvId, "{$body} [Agendar demo]", private: true);
        }

    }

    public function sendFollowUp2h(int $chatwootConvId, string $recipientPhone, string $body): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $recipientPhone,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'button',
                    'body' => ['text' => $body],
                    'action' => [
                        'buttons' => [
                            ['type' => 'reply', 'reply' => ['id' => 'agendar_demo', 'title' => 'Agendar demo']],
                            ['type' => 'reply', 'reply' => ['id' => 'escribir_manana', 'title' => 'Sí, escríbeme mañana']],
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            Log::error('ChatwootApiService: failed to send 2h follow-up', [
                'conv_id' => $chatwootConvId,
                'phone' => $recipientPhone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $this->send($chatwootConvId, "{$body} [Agendar demo | Sí, escríbeme mañana]", private: true);
        }

    }

    public function sendReminderButtons(int $convId, string $phone, string $body, ?string $meetUrl = null): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');

        $buttons = [];

        $buttons[] = ['type' => 'reply', 'reply' => ['id' => 'confirmar_demo', 'title' => 'Sí, me conecto']];
        $buttons[] = ['type' => 'reply', 'reply' => ['id' => 'cambiar_horario', 'title' => 'Cambiar horario']];
        $buttons[] = ['type' => 'reply', 'reply' => ['id' => 'entrar_a_demo', 'title' => 'Entrar a la demo']];

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'button',
                    'body' => ['text' => $body],
                    'action' => ['buttons' => $buttons],
                ],
            ]);

        Log::debug('ChatwootApiService: reminder buttons response', [
            'conv_id' => $convId,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->failed()) {
            Log::error('ChatwootApiService: failed to send reminder buttons', [
                'conv_id' => $convId,
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $note = $meetUrl
                ? "{$body} [Sí, me conecto | Cambiar horario | Entrar a la demo]"
                : "{$body} [Sí, me conecto | Cambiar horario]";
    
            $this->send($convId, $note, private: true);
        }

    }

    public function sendFollowUp22hTemplate(int $convId, string $phone, string $nombre): void
    {
        $this->sendTemplate($convId, $phone, 'scheduler_22h_follow_up', [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
            ]],
            ['type' => 'button', 'sub_type' => 'flow', 'index' => '0', 'parameters' => [
                ['type' => 'action', 'action' => ['flow_token' => 'conv_'.$convId]],
            ]],
        ]);
    }

    public function sendFollowUp3dTemplate(int $convId, string $phone, string $nombre): void
    {
        $this->sendTemplate($convId, $phone, 'scheduler_3d_follow_up', [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
            ]],
            ['type' => 'button', 'sub_type' => 'flow', 'index' => '0', 'parameters' => [
                ['type' => 'action', 'action' => ['flow_token' => 'conv_'.$convId]],
            ]],
        ]);
    }

    public function send24hReminderTemplate(int $convId, string $phone, string $nombre, string $hora): void
    {
        $this->sendTemplate($convId, $phone, 'scheduler_meeting_24h_reminder', [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
                ['type' => 'text', 'parameter_name' => 'hora', 'text' => $hora],
            ]],
            ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [
                ['type' => 'payload', 'payload' => 'confirmar_demo'],
            ]],
            ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '1', 'parameters' => [
                ['type' => 'payload', 'payload' => 'cambiar_horario'],
            ]],
        ]);
    }

    public function send2hReminderTemplate(int $convId, string $phone, string $nombre, string $hora, string $meetUrl): void
    {
        $components = [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
                ['type' => 'text', 'parameter_name' => 'hora', 'text' => $hora],
            ]],
            ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [
                ['type' => 'payload', 'payload' => 'confirmar_demo'],
            ]],
            ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '1', 'parameters' => [
                ['type' => 'payload', 'payload' => 'cambiar_horario'],
            ]],
        ];

        if ($meetUrl) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '2', 'parameters' => [
                ['type' => 'text', 'text' => basename($meetUrl)],
            ]];
        }

        $this->sendTemplate($convId, $phone, 'scheduler_meeting_2h_reminder', $components);
    }

    public function sendPostMeetingTemplate(int $convId, string $phone, string $nombre, ?string $email): void
    {
        $params = [['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre]];
        if ($email) {
            $params[] = ['type' => 'text', 'parameter_name' => 'correo', 'text' => $email];
        }

        $this->sendTemplate($convId, $phone, 'scheduler_post_meeting', [
            ['type' => 'body', 'parameters' => $params],
        ]);
    }

    private function sendTemplate(int $convId, string $phone, string $templateName, array $components): void
    {
        $components = array_map(function (array $component) {
            if ($component['type'] === 'body' && isset($component['parameters'])) {
                $component['parameters'] = array_map(function (array $param) {
                    if (($param['text'] ?? '') === '') {
                        $param['text'] = '👋';
                    }

                    return $param;
                }, $component['parameters']);
            }

            return $component;
        }, $components);

        $version = config('whatsapp.api_version', 'v21.0');
        $phoneId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');

        Log::info('Whatsapp template http request structure', [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => 'es'],
                'components' => $components,
            ],
        ]);

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => 'es'],
                    'components' => $components,
                ],
            ]);

        Log::debug('ChatwootApiService: template response', [
            'template' => $templateName,
            'conv_id' => $convId,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->failed()) {
            Log::error('ChatwootApiService: failed to send template', [
                'template' => $templateName,
                'conv_id' => $convId,
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $this->send($convId, "[Template: {$templateName}]", private: true);
        }

    }

    public function handoff(int $chatwootConvId, ?string $note = null): void
    {
        if ($note) {
            $this->send($chatwootConvId, "Bot handoff: {$note}", true);
        }

        $this->addLabel($chatwootConvId, 'bot-handoff');

        Http::withHeaders($this->headers())
            ->timeout(10)
            ->patch("{$this->baseUrl()}/conversations/{$chatwootConvId}", [
                'status' => 'open',
            ]);
    }

    private function addLabel(int $chatwootConvId, string $label): void
    {
        $response = Http::withHeaders($this->headers())
            ->timeout(10)
            ->get("{$this->baseUrl()}/conversations/{$chatwootConvId}/labels");

        $existing = $response->json('payload', []);
        $labels = array_unique([...$existing, $label]);

        Http::withHeaders($this->headers())
            ->timeout(10)
            ->post("{$this->baseUrl()}/conversations/{$chatwootConvId}/labels", [
                'labels' => $labels,
            ]);
    }
}
