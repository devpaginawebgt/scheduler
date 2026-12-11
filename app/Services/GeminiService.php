<?php

namespace App\Services;

use App\Models\BotMeta;
use App\Models\GeminiLog;
use App\Models\Question;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    public function classify(array $history, string $name = '', string $origin = '', bool $hasAppointment = false, ?int $chatwootConvId = null): array
    {
        $model = config('chatwoot.gemini_model', 'gemini-3.5-flash-lite');
        $apiKey = config('chatwoot.gemini_api_key');

        $historyText = '';
        foreach ($history as $msg) {
            $role = $msg['role'] === 'bot' ? 'Bot' : 'Usuario';
            $historyText .= "{$role}: {$msg['text']}\n";
        }

        $originLabels = BotMeta::allWithPrefix('origin_label_')
            ->mapWithKeys(fn ($v, $k) => [substr($k, strlen('origin_label_')) => $v]);

        $contextLines = [];
        if ($name) {
            $contextLines[] = "El usuario se llama {$name}.";
        }
        if ($origin && $originLabels->has($origin)) {
            $contextLines[] = 'El usuario llegó a través de: '.$originLabels->get($origin).'.';
        }
        if ($hasAppointment) {
            $contextLines[] = 'El usuario ya tiene una reunión agendada con PWG.';
        }
        $userContext = $contextLines ? implode("\n", $contextLines)."\n\n" : '';

        $body = [
            'system_instruction' => [
                'parts' => [['text' => $this->buildSystemPrompt()]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userContext."Historial de conversación:\n{$historyText}"]],
                ],
            ],
            'generationConfig' => [
                'maxOutputTokens' => (int) BotMeta::get('gemini_max_output_tokens', 10000),
                'thinkingConfig' => [
                    'includeThoughts' => false,
                    'thinkingLevel' => BotMeta::get('gemini_thinking_level', 'low'),
                ],
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'categoria' => ['type' => 'string'],
                        'mensaje' => ['type' => 'string'],
                    ],
                    'required' => ['categoria', 'mensaje'],
                ],
            ],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $startMs = (int) round(microtime(true) * 1000);
        $response = Http::timeout((int) BotMeta::get('gemini_timeout_seconds', 15))->post($url, $body);
        $durationMs = (int) round(microtime(true) * 1000) - $startMs;

        if ($response->failed()) {
            Log::error('GeminiService: HTTP error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            GeminiLog::create([
                'chatwoot_conversation_id' => $chatwootConvId,
                'model' => $model,
                'duration_ms' => $durationMs,
                'success' => false,
                'error' => "HTTP {$response->status()}: {$response->body()}",
            ]);

            return $this->fallback();
        }

        $data = $response->json();
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        $inputTokens = $data['usageMetadata']['promptTokenCount'] ?? null;
        $outputTokens = $data['usageMetadata']['candidatesTokenCount'] ?? null;

        if (! $text) {
            Log::warning('GeminiService: empty response', ['data' => $data]);

            GeminiLog::create([
                'chatwoot_conversation_id' => $chatwootConvId,
                'model' => $model,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'duration_ms' => $durationMs,
                'success' => false,
                'error' => 'Empty response from Gemini',
            ]);

            return $this->fallback();
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded) || empty($decoded['categoria']) || empty($decoded['mensaje'])) {
            Log::warning('GeminiService: unexpected JSON', ['text' => $text]);

            GeminiLog::create([
                'chatwoot_conversation_id' => $chatwootConvId,
                'model' => $model,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'duration_ms' => $durationMs,
                'success' => false,
                'error' => "Unexpected JSON: {$text}",
            ]);

            return $this->fallback();
        }

        GeminiLog::create([
            'chatwoot_conversation_id' => $chatwootConvId,
            'model' => $model,
            'categoria' => $decoded['categoria'],
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'duration_ms' => $durationMs,
            'success' => true,
        ]);

        return [
            'categoria' => $decoded['categoria'],
            'mensaje' => $decoded['mensaje'],
        ];
    }

    private function buildSystemPrompt(): string
    {
        $questions = Question::all(['question', 'answer']);

        $qaBlock = $questions->isEmpty()
            ? '(Sin preguntas frecuentes cargadas.)'
            : $questions
                ->map(fn (Question $q) => "P: {$q->question}\nR: {$q->answer}")
                ->implode("\n\n");

        return str_replace('{{FAQ_QUESTIONS}}', $qaBlock, BotMeta::get('gemini_system_prompt'));
    }

    private function fallback(): array
    {
        return [
            'categoria' => 'agente',
            'mensaje' => BotMeta::get('msg_gemini_fallback'),
        ];
    }
}
