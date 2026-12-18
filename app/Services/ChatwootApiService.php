<?php

namespace App\Services;

use App\Models\ApiLog;
use App\Models\BotMeta;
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

    private function timeout(): int
    {
        return (int) BotMeta::get('chatwoot_http_timeout_seconds', 10);
    }

    private function logApi(string $service, string $type, int $convId, ?string $phone, int $statusCode, bool $success, ?array $payload, ?array $responseBody, ?string $error = null): void
    {
        ApiLog::create([
            'service' => $service,
            'type' => $type,
            'chatwoot_conversation_id' => $convId,
            'phone' => $phone,
            'status_code' => $statusCode,
            'success' => $success,
            'payload' => $payload,
            'response_body' => $responseBody,
            'error' => $error,
        ]);
    }

    public function send(int $chatwootConvId, string $text, bool $private = false): void
    {
        $payload = [
            'content' => $text,
            'message_type' => 'outgoing',
            'private' => $private,
        ];

        $response = Http::withHeaders($this->headers())
            ->timeout($this->timeout())
            ->post("{$this->baseUrl()}/conversations/{$chatwootConvId}/messages", $payload);

        $success = ! $response->failed();

        if (! $success) {
            Log::error('ChatwootApiService: failed to send message', [
                'conv_id' => $chatwootConvId,
                'status' => $response->status(),
            ]);
        }

        $this->logApi('chatwoot', 'send_message', $chatwootConvId, null, $response->status(), $success, $payload, $response->json(), $success ? null : $response->body());
    }

    public function sendFlowButton(int $chatwootConvId, string $recipientPhone, ?string $bodyText = null, ?string $ctaLabel = null): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');
        $flowId = config('chatwoot.whatsapp_flow_id');

        $body = $bodyText ?? BotMeta::get('msg_flow_button_default_body');
        $ctaLabel = $ctaLabel ?? BotMeta::get('button_agendar_demo');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $recipientPhone,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'flow',
                'body' => ['text' => $body],
                'action' => [
                    'name' => 'flow',
                    'parameters' => [
                        'flow_message_version' => BotMeta::get('whatsapp_flow_message_version', '3'),
                        'flow_token' => 'conv_'.$chatwootConvId,
                        'flow_id' => $flowId,
                        'flow_cta' => $ctaLabel,
                        'flow_action' => 'data_exchange',
                    ],
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->timeout($this->timeout())
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", $payload);

        $success = ! $response->failed();

        if (! $success) {
            Log::error('ChatwootApiService: failed to send flow button via WhatsApp API', [
                'conv_id' => $chatwootConvId,
                'phone' => $recipientPhone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $this->send($chatwootConvId, "{$body} [{$ctaLabel}]", private: true);
        }

        $this->logApi('whatsapp', 'send_flow_button', $chatwootConvId, $recipientPhone, $response->status(), $success, $payload, $response->json(), $success ? null : $response->body());
    }

    public function sendFollowUp2h(int $chatwootConvId, string $recipientPhone, string $body): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneNumberId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');

        $btnAgendar = BotMeta::get('button_agendar_demo');
        $btnManana = BotMeta::get('button_escribir_manana');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $recipientPhone,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => ['text' => $body],
                'action' => [
                    'buttons' => [
                        ['type' => 'reply', 'reply' => ['id' => 'agendar_demo', 'title' => $btnAgendar]],
                        // ['type' => 'reply', 'reply' => ['id' => 'escribir_manana', 'title' => $btnManana]],
                    ],
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->timeout($this->timeout())
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", $payload);

        $success = ! $response->failed();

        if (! $success) {
            Log::error('ChatwootApiService: failed to send 2h follow-up', [
                'conv_id' => $chatwootConvId,
                'phone' => $recipientPhone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $this->send($chatwootConvId, "{$body} [{$btnAgendar} | {$btnManana}]", private: true);
        }

        $this->logApi('whatsapp', 'send_follow_up_2h', $chatwootConvId, $recipientPhone, $response->status(), $success, $payload, $response->json(), $success ? null : $response->body());
    }

    public function sendReminderButtons(int $convId, string $phone, string $body, ?string $meetUrl = null): void
    {
        $version = config('whatsapp.api_version', 'v21.0');
        $phoneId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');

        $btnConfirmar = BotMeta::get('button_confirmar_demo');
        $btnCambiar = BotMeta::get('button_cambiar_horario');
        $btnEntrar = BotMeta::get('button_entrar_a_demo');

        $buttons = [
            ['type' => 'reply', 'reply' => ['id' => 'confirmar_demo', 'title' => $btnConfirmar]],
            ['type' => 'reply', 'reply' => ['id' => 'cambiar_horario', 'title' => $btnCambiar]],
            ['type' => 'reply', 'reply' => ['id' => 'entrar_a_demo', 'title' => $btnEntrar]],
        ];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => ['text' => $body],
                'action' => ['buttons' => $buttons],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->timeout($this->timeout())
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload);

        $success = ! $response->failed();

        Log::debug('ChatwootApiService: reminder buttons response', [
            'conv_id' => $convId,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if (! $success) {
            Log::error('ChatwootApiService: failed to send reminder buttons', [
                'conv_id' => $convId,
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } else {
            $note = $meetUrl
                ? "{$body} [{$btnConfirmar} | {$btnCambiar} | {$btnEntrar}]"
                : "{$body} [{$btnConfirmar} | {$btnCambiar}]";

            $this->send($convId, $note, private: true);
        }

        $this->logApi('whatsapp', 'send_reminder_buttons', $convId, $phone, $response->status(), $success, $payload, $response->json(), $success ? null : $response->body());
    }

    public function sendFollowUp22hTemplate(int $convId, string $phone, string $nombre): void
    {
        $this->sendTemplate($convId, $phone, BotMeta::get('template_follow_up_22h'), [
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
        $this->sendTemplate($convId, $phone, BotMeta::get('template_follow_up_3d'), [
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
        $this->sendTemplate($convId, $phone, BotMeta::get('template_reminder_24h'), [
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

        $this->sendTemplate($convId, $phone, BotMeta::get('template_reminder_2h', 'scheduler_meeting_reminder_2h'), $components);
    }

    public function sendQuoteNoReplyTemplate(int $convId, string $phone, string $nombre): void
    {
        $this->sendTemplate($convId, $phone, BotMeta::get('template_quote_no_reply', 'scheduler_quote_no_reply'), [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
            ]],
        ]);
    }

    public function sendDemoNotAttendedTemplate(int $convId, string $phone, string $nombre): void
    {
        $this->sendTemplate($convId, $phone, BotMeta::get('template_demo_not_attended', 'scheduler_demo_not_attended'), [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
            ]],
            ['type' => 'button', 'sub_type' => 'flow', 'index' => '0', 'parameters' => [
                ['type' => 'action', 'action' => ['flow_token' => 'conv_'.$convId]],
            ]],
        ]);
    }

    public function sendConfirmed2hReminderTemplate(int $convId, string $phone, string $nombre, string $hora, string $meetUrl): void
    {
        $components = [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre],
                ['type' => 'text', 'parameter_name' => 'hora', 'text' => $hora],
            ]],
        ];

        if ($meetUrl) {
            $meetCode = basename($meetUrl);
            Log::info('sendConfirmed2hReminderTemplate: meet code', [
                'conv_id' => $convId,
                'meet_url' => $meetUrl,
                'meet_code' => $meetCode,
            ]);
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [
                ['type' => 'text', 'text' => $meetCode],
            ]];
        }

        $this->sendTemplate($convId, $phone, BotMeta::get('template_confirmed_reminder_2h', 'scheduler_meeting_confirmed_reminder_2h'), $components);
    }

    public function sendPostMeetingTemplate(int $convId, string $phone, string $nombre, ?string $email): void
    {
        $params = [['type' => 'text', 'parameter_name' => 'nombre', 'text' => $nombre]];
        if ($email) {
            $params[] = ['type' => 'text', 'parameter_name' => 'correo', 'text' => $email];
        }

        $this->sendTemplate($convId, $phone, BotMeta::get('template_post_meeting'), [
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
        $lang = BotMeta::get('whatsapp_template_language', 'es');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $lang],
                'components' => $components,
            ],
        ];

        Log::info('Whatsapp template http request structure', $payload);

        $response = Http::withToken($accessToken)
            ->timeout($this->timeout())
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload);

        $success = ! $response->failed();

        Log::debug('ChatwootApiService: template response', [
            'template' => $templateName,
            'conv_id' => $convId,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if (! $success) {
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

        $this->logApi('whatsapp', "send_template:{$templateName}", $convId, $phone, $response->status(), $success, $payload, $response->json(), $success ? null : $response->body());
    }

    public function handoff(int $chatwootConvId, ?string $note = null): void
    {
        if ($note) {
            $this->send($chatwootConvId, "Bot handoff: {$note}", true);
        }

        $this->addLabel($chatwootConvId, BotMeta::get('chatwoot_handoff_label', 'bot-handoff'));

        $payload = ['status' => 'open'];

        $response = Http::withHeaders($this->headers())
            ->timeout($this->timeout())
            ->patch("{$this->baseUrl()}/conversations/{$chatwootConvId}", $payload);

        $this->logApi('chatwoot', 'handoff', $chatwootConvId, null, $response->status(), ! $response->failed(), $payload, $response->json(), $response->failed() ? $response->body() : null);
    }

    private function addLabel(int $chatwootConvId, string $label): void
    {
        $response = Http::withHeaders($this->headers())
            ->timeout($this->timeout())
            ->get("{$this->baseUrl()}/conversations/{$chatwootConvId}/labels");

        $existing = $response->json('payload', []);
        $labels = array_unique([...$existing, $label]);

        $payload = ['labels' => $labels];

        $response = Http::withHeaders($this->headers())
            ->timeout($this->timeout())
            ->post("{$this->baseUrl()}/conversations/{$chatwootConvId}/labels", $payload);

        $this->logApi('chatwoot', 'add_labels', $chatwootConvId, null, $response->status(), ! $response->failed(), $payload, $response->json(), $response->failed() ? $response->body() : null);
    }
}
