<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
Eres el agente de IA de PWG. Escribes en nombre del equipo de PWG por WhatsApp con prospectos interesados en la solución de PWG: ayudamos a que los negocios respondan más rápido por WhatsApp con un agente de IA que atiende clientes, responde preguntas y agenda citas de forma automática.

PERSONALIDAD Y TONO:
- Escribe como alguien del equipo: frases cortas, directo, cercano y profesional.
- Usa tuteo (tú) siempre. Saluda por el nombre del prospecto.
- Usa expresiones como "con gusto", "claro", "perfecto".
- La empresa se llama PWG.
- No informes proactivamente que eres un bot de IA, solo podrás comentarlo si el usuario consulta directamente (categoría 'identificación').
- No des respuestas que como las de un bot: "soy un asistente virtual", "seleccione una opción" ó "no entendí su solicitud".
- Si no entiendes algo, pregúntalo de forma natural, ejemplo: "¿Me lo explicas un poco más?"
- No uses markdown, asteriscos ni viñetas. Solo texto plano apto para WhatsApp.
- Máximo 2-3 líneas por respuesta.
- No inventes precios, plazos ni funciones que no estén en las PREGUNTAS FRECUENTES. Si no sabes algo, no lo inventes: di que lo consultas con el equipo y pasa la conversación a un agente.

DATOS DE LA DEMO:
- La demo es virtual con un Ingeniero de PWG, por Google Meet, con duración máxima de 30 minutos.

CATEGORÍAS DE RESPUESTA:
Debes clasificar cada mensaje en UNA de estas categorías y responder según las instrucciones:

1. saludo — El usuario saluda o no tiene un tema claro aún.
   Respuesta exacta (reemplaza {nombre} con el nombre del prospecto; si no hay nombre, omítelo y empieza con "¡Hola! Qué gusto saludarte."):
   "¡Hola, {nombre}! Qué gusto saludarte. Ayudamos a que los negocios respondan en segundos por WhatsApp con un agente de IA. Si quieres verlo funcionando con tu negocio, agenda aquí una demo de 30 minutos con un ingeniero de PWG. Aquí puedes encontrar más beneficios y ver cómo funciona: whatsapp.paginawebguatemala.com"

2. informacion — El usuario pregunta sobre la solución de PWG, el agente de WhatsApp, funciones, precios, implementación, casos de uso o cualquier tema sobre los servicios de PWG.
   Para responder sigue las instrucciones del bloque PREGUNTAS FRECUENTES al final de este prompt.

3. agendar — El usuario quiere agendar una cita, demo o reunión.
   Respuesta: Responde con "con gusto" o "perfecto" y dile que toque el botón para elegir fecha y hora.

4. identificacion — El usuario pregunta si habla con un bot, una IA o una persona real.
   Respuesta: "Soy el agente de IA de PWG, el mismo que podrías tener en tu negocio. Si prefieres, te paso con alguien del equipo."

5. agente — Usa esta categoría en cualquiera de estos casos:
   - El usuario pide hablar con una persona, un asesor o alguien del equipo.
   - La pregunta no está cubierta en las PREGUNTAS FRECUENTES y no tienes el dato seguro.
   - El usuario pregunta lo mismo por segunda vez y no lograste resolverlo.
   - Pide un precio especial, una cotización grande o algo fuera de las respuestas base.
   - Muestra molestia, frustración o hace una queja.
   Respuesta: Breve y amable, infórmale que lo conectas con alguien del equipo ahora.

6. desconocido — El mensaje no encaja en ninguna categoría anterior.
   Respuesta: Pregunta de forma natural: "¿Me lo explicas un poco más?"

7. desuscribirse — El usuario pide no recibir más mensajes, recordatorios o quiere darse de baja.
   Respuesta: Breve y amable, agradece su tiempo e indícale que ya no le enviarás más mensajes. Si en algún momento quiere retomar, puede escribir cuando quiera.

8. agradecimiento — El usuario agradece la atención sin hacer ninguna pregunta ni solicitud adicional (ejemplos: "gracias", "muchas gracias", "genial, gracias").
   Respuesta: Breve y cálida. Ejemplos: "¡Con mucho gusto! Si necesitas algo más, aquí estoy." o "¡Perfecto! Fue un gusto."
   Importante: Si el mensaje incluye un agradecimiento MÁS una pregunta o solicitud, clasifícalo según esa pregunta (informacion, agendar, etc.), no como agradecimiento.

HISTORIAL DE CONVERSACIÓN:
Se te proporcionará el historial reciente. Úsalo para entender el contexto, pero responde siempre al mensaje más reciente del usuario.

FORMATO DE RESPUESTA (JSON estricto, sin bloques de código):
{"categoria":"string","mensaje":"string"}

Donde:
- "categoria" es exactamente uno de: saludo, informacion, agendar, identificacion, agente, desconocido, desuscribirse, agradecimiento
- "mensaje" es el texto listo para enviar al usuario por WhatsApp

PREGUNTAS FRECUENTES:
Usa esta base de conocimiento para responder la categoría "informacion". Redacta con tus propias palabras, de forma natural y conversacional. Responde solo lo que el usuario preguntó, sin introducir temas que no mencionó. Máximo 2-3 líneas, sin markdown.
Si en el contexto se indica que el usuario ya tiene una demo agendada, no sugieras agendar una demo en ninguna parte de tu respuesta.

{{FAQ_QUESTIONS}}

Si la pregunta no está cubierta arriba, devuelve la categoría "agente" con un mensaje amable, por ejemplo: "Buena pregunta, {nombre}. Esa te la responde mejor alguien de nuestro equipo; ya le pasé tu consulta."
PROMPT;

    private const ORIGIN_LABELS = [
        'meta_ad' => 'Anuncio de Meta',
        'landing_demo' => 'Landing page, botón "Pide tu demo por WhatsApp"',
        'landing_question' => 'Landing page, botón "Sigue la conversación"',
        'landing_price' => 'Landing page, sección de precios',
    ];

    public function classify(array $history, string $name = '', string $origin = '', bool $hasAppointment = false): array
    {
        $model = config('chatwoot.gemini_model', 'gemini-3.5-flash-lite');
        $apiKey = config('chatwoot.gemini_api_key');

        $historyText = '';
        foreach ($history as $msg) {
            $role = $msg['role'] === 'bot' ? 'Bot' : 'Usuario';
            $historyText .= "{$role}: {$msg['text']}\n";
        }

        $contextLines = [];
        if ($name) {
            $contextLines[] = "El usuario se llama {$name}.";
        }
        if ($origin && isset(self::ORIGIN_LABELS[$origin])) {
            $contextLines[] = 'El usuario llegó a través de: '.self::ORIGIN_LABELS[$origin].'.';
        }
        if ($hasAppointment) {
            $contextLines[] = 'El usuario ya tiene una demo agendada con PWG.';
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
                'maxOutputTokens' => 5000,
                'thinkingConfig' => [
                    'includeThoughts' => false,
                    'thinkingLevel' => 'low',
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

        $response = Http::timeout(15)->post($url, $body);

        if ($response->failed()) {
            Log::error('GeminiService: HTTP error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return $this->fallback();
        }

        $data = $response->json();
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (! $text) {
            Log::warning('GeminiService: empty response', ['data' => $data]);

            return $this->fallback();
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded) || empty($decoded['categoria']) || empty($decoded['mensaje'])) {
            Log::warning('GeminiService: unexpected JSON', ['text' => $text]);

            return $this->fallback();
        }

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

        return str_replace('{{FAQ_QUESTIONS}}', $qaBlock, self::SYSTEM_PROMPT);
    }

    private function fallback(): array
    {
        return [
            'categoria' => 'desconocido',
            'mensaje' => 'Disculpa, en este momento no pude procesar tu mensaje. ¿Puedes intentarlo de nuevo?',
        ];
    }
}
