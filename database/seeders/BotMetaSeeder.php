<?php

namespace Database\Seeders;

use App\Models\BotMeta;
use Illuminate\Database\Seeder;

class BotMetaSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            // Numeric configs
            ['code' => 'bot_history_max',  'value' => '16'],
            ['code' => 'bot_max_msg_len',  'value' => '600'],
            ['code' => 'bot_max_bot_msgs', 'value' => '16'],

            // Handoff triggers
            ['code' => 'msg_too_long',     'value' => 'Para continuar ayudándote con tu solicitud, te pondré en contacto con uno de nuestros agentes.'],
            ['code' => 'msg_limit_reached', 'value' => 'Para dar seguimiento a tu solicitud, te comunicaré con uno de nuestros agentes.'],

            // Button reply responses
            ['code' => 'msg_messaging_consent', 'value' => 'Perfecto, te escribo mañana. Mientras tanto, el botón queda disponible si decides agendar antes.'],

            // Appointment confirmation (use {meet_url} as placeholder)
            ['code' => 'msg_appointment_confirmed_with_link', 'value' => '¡Perfecto! Te esperamos. Aquí tienes el enlace: {meet_url}'],
            ['code' => 'msg_appointment_confirmed_no_link',   'value' => '¡Perfecto! Te esperamos en la reunión.'],

            // Demo meeting info
            ['code' => 'msg_demo_link',    'value' => '¿Todo listo? Aquí tienes el enlace: {meet_url}'],
            ['code' => 'msg_demo_no_link', 'value' => '¿Todo listo? Accede desde la invitación enviada a tu correo electrónico.'],

            // Handoff suffix variants
            ['code' => 'msg_handoff_during_hours_with_appt', 'value' => 'Un agente te responde en unos minutos.'],
            ['code' => 'msg_handoff_after_hours_with_appt',  'value' => 'Nuestro equipo te escribe mañana a primera hora.'],
            ['code' => 'msg_handoff_during_hours_no_appt',   'value' => 'Un agente te responde en unos minutos. Mientras tanto, si quieres, deja agendada tu reunión.'],
            ['code' => 'msg_handoff_after_hours_no_appt',    'value' => 'Nuestro equipo te escribe mañana a primera hora. Mientras tanto, ¿quieres dejar agendada tu reunión?'],

            // WhatsApp Flow button labels (incoming text the user sends when tapping a button)
            ['code' => 'button_agendar_demo',    'value' => 'Agendar reunión'],
            ['code' => 'button_reagendar',       'value' => 'Reagendar'],
            ['code' => 'button_cambiar_horario', 'value' => 'Cambiar horario'],
            ['code' => 'button_escribir_manana', 'value' => 'Sí, escríbeme mañana'],
            ['code' => 'button_confirmar_demo',  'value' => 'Sí, me conecto'],
            ['code' => 'button_entrar_a_demo',   'value' => 'Entrar a la reunión'],

            // Reschedule flow: prompt shown when user taps "Cambiar horario"
            ['code' => 'msg_reschedule_prompt',   'value' => 'Con gusto, desde acá puedes reagendar tu reunión.'],
            ['code' => 'msg_slot_unavailable',     'value' => 'El horario que seleccionaste ya no está disponible. Por favor, elige otro.'],

            // Conversation origin detection (incoming text → origin code suffix)
            ['code' => 'source_meta_ad',          'value' => 'Hola, vi su anuncio y quiero saber cómo responder más rápido en WhatsApp.'],
            ['code' => 'source_landing_demo',     'value' => 'Hola, vengo de la página y quiero agendar una demo de PWG Responde.'],
            ['code' => 'source_landing_question', 'value' => 'Hola, ya vi la página y tengo una pregunta'],
            ['code' => 'source_landing_price',    'value' => 'Hola, quiero información sobre los precios de PWG Responde.'],

            // Calendar event config
            ['code' => 'calendar_event_duration_minutes', 'value' => '30'],
            ['code' => 'calendar_event_title_prefix',     'value' => 'Reunión IA Conversacional - '],

            // WhatsApp flow: mensajes-per-day labels (key = numeric value sent by flow)
            ['code' => 'flow_mensajes_1', 'value' => 'Menos de 50'],
            ['code' => 'flow_mensajes_2', 'value' => 'Entre 50 a 200'],
            ['code' => 'flow_mensajes_3', 'value' => 'Más de 200'],
            ['code' => 'flow_mensajes_4', 'value' => 'No estoy seguro'],

            // WhatsApp flow: appointment confirmation message parts (use {placeholder} for dynamic values)
            ['code' => 'flow_confirmation_fallback',    'value' => 'Listo, {first_name}. Tu reunión ha sido agendada. Te esperamos pronto.'],
            ['code' => 'flow_confirmation_base',        'value' => 'Listo, {first_name}. Tu reunión quedó agendada:'],
            ['code' => 'flow_confirmation_link_only',   'value' => 'Enlace: {event_link}'],
            ['code' => 'flow_confirmation_invite_only', 'value' => 'También te enviamos la invitación a {email}.'],
            ['code' => 'flow_confirmation_cta',         'value' => 'Ten a mano las preguntas que más te hacen tus clientes y vemos cómo las respondería el agente.'],

            // Gemini API config
            ['code' => 'gemini_max_output_tokens', 'value' => '10000'],
            ['code' => 'gemini_timeout_seconds',   'value' => '15'],
            ['code' => 'gemini_thinking_level',    'value' => 'low'],

            // Gemini: fallback message when API call fails — triggers agent handoff
            ['code' => 'msg_gemini_fallback', 'value' => 'Te conectaré con alguien del equipo para que pueda apoyarte.'],

            // Gemini: origin labels used in conversation context (suffix matches origin code)
            ['code' => 'origin_label_meta_ad',          'value' => 'Anuncio de Meta'],
            ['code' => 'origin_label_landing_demo',     'value' => 'Landing page, botón "Pide tu demo por WhatsApp"'],
            ['code' => 'origin_label_landing_question', 'value' => 'Landing page, botón "Sigue la conversación"'],
            ['code' => 'origin_label_landing_price',    'value' => 'Landing page, sección de precios'],

            // Bot misc config
            ['code' => 'bot_handoff_hours_start', 'value' => '8'],
            ['code' => 'bot_handoff_hours_end',   'value' => '17'],
            ['code' => 'bot_default_lead_name',   'value' => 'Usuario'],

            // Chatwoot / WhatsApp API config
            ['code' => 'chatwoot_http_timeout_seconds',  'value' => '10'],
            ['code' => 'chatwoot_handoff_label',          'value' => 'bot-handoff'],
            ['code' => 'whatsapp_template_language',      'value' => 'es'],
            ['code' => 'whatsapp_flow_message_version',   'value' => '3'],

            // Flow button default body (shown when no custom body is passed)
            ['code' => 'msg_flow_button_default_body', 'value' => '¡Perfecto! Agendemos tu reunión. Completa tus datos y selecciona la fecha y hora que te queden mejor.'],

            // WhatsApp template names (must match names registered in WhatsApp Business Manager)
            ['code' => 'template_demo_not_attended', 'value' => 'scheduler_demo_not_attended'],
            ['code' => 'template_quote_no_reply',    'value' => 'scheduler_quote_no_reply'],
            ['code' => 'template_follow_up_22h',    'value' => 'scheduler_22h_follow_up'],
            ['code' => 'template_follow_up_3d',   'value' => 'scheduler_3d_follow_up'],
            ['code' => 'template_reminder_24h',   'value' => 'scheduler_meeting_24h_reminder'],
            ['code' => 'template_reminder_2h',    'value' => 'scheduler_meeting_reminder_2h'],
            ['code' => 'template_post_meeting',   'value' => 'scheduler_post_meeting'],

            // Follow-up command: timing configs
            ['code' => 'follow_up_business_hours_start',    'value' => '8'],
            ['code' => 'follow_up_business_hours_end',      'value' => '18'],
            ['code' => 'follow_up_2h_delay_hours',          'value' => '2'],
            ['code' => 'follow_up_22h_delay_hours',         'value' => '22'],
            ['code' => 'follow_up_3d_delay_days',           'value' => '3'],
            ['code' => 'follow_up_post_meeting_delay_minutes', 'value' => '30'],
            ['code' => 'follow_up_24h_window_start_hours',  'value' => '23'],
            ['code' => 'follow_up_24h_window_end_hours',    'value' => '25'],
            ['code' => 'follow_up_2h_window_start_hours',   'value' => '1'],
            ['code' => 'follow_up_2h_window_end_hours',     'value' => '3'],

            // Follow-up command: outgoing messages (use {nombre}, {hora}, {email} as placeholders)
            ['code' => 'follow_up_2h_body_with_name',  'value' => '{nombre}, ya viste dos cosas: nuestro Agente de IA responde en segundos y, con este mensaje, también da seguimiento a quien preguntó.
            
Y funciona con la API oficial de Meta: tu número corre menos riesgo de bloqueo que con apps no oficiales.
Te falta ver cómo agenda una cita. Toca el botón y elige el día y la hora. En esa reunión, sin costo, nos cuentas de tu negocio y vemos cómo te podemos ayudar.'],
            ['code' => 'follow_up_2h_body_no_name',    'value' => 'Has visto dos cosas: nuestro Agente de IA responde en segundos y, con este mensaje, también da seguimiento a quien preguntó.
            
Y funciona con la API oficial de Meta: tu número corre menos riesgo de bloqueo que con apps no oficiales.
Te falta ver cómo agenda una cita. Toca el botón y elige el día y la hora. En esa reunión, sin costo, nos cuentas de tu negocio y vemos cómo te podemos ayudar.'],
            ['code' => 'follow_up_22h_body_with_name', 'value' => 'Hola {nombre}, nos escribiste para ver cómo responder más rápido por WhatsApp. ¿Te quedó alguna duda que te pueda aclarar? Si prefieres, agenda tu reunión aquí.'],
            ['code' => 'follow_up_22h_body_no_name',   'value' => 'Hola, nos escribiste para ver cómo responder más rápido por WhatsApp. ¿Te quedó alguna duda que te pueda aclarar? Si prefieres, agenda tu reunión aquí.'],
            ['code' => 'follow_up_3d_body_with_name',  'value' => 'Hola {nombre}, ¿todavía te interesa saber cómo responder más rápido por WhatsApp?'],
            ['code' => 'follow_up_3d_body_no_name',    'value' => 'Hola, ¿todavía te interesa saber cómo responder más rápido por WhatsApp?'],
            ['code' => 'follow_up_24h_reminder_with_name', 'value' => 'Hola {nombre}, te recordamos que mañana a las {hora} tienes tu reunión con un ingeniero de PWG por Google Meet. ¿Nos confirmas si te conectas?'],
            ['code' => 'follow_up_24h_reminder_no_name',   'value' => 'Hola, te recordamos que mañana a las {hora} tienes tu reunión con un ingeniero de PWG por Google Meet. ¿Nos confirmas si te conectas?'],
            ['code' => 'follow_up_2h_reminder_with_name',  'value' => 'Hola {nombre}, te recordamos tu reunión con un ingeniero de PWG a las {hora} . ¿Nos confirmas si te conectas?'],
            ['code' => 'follow_up_2h_reminder_no_name',    'value' => 'Hola, te recordamos tu reunión con un ingeniero de PWG a las {hora} . ¿Nos confirmas si te conectas?'],
            ['code' => 'follow_up_2h_confirmed_reminder_with_name', 'value' => 'Hola {nombre}, tu reunión con PWG es hoy a las {hora}. Gracias por confirmar tu asistencia ¡Te esperamos!'],
            ['code' => 'follow_up_2h_confirmed_reminder_no_name',   'value' => 'Hola, tu reunión con PWG es hoy a las {hora}. Gracias por confirmar tu asistencia ¡Te esperamos!'],
            ['code' => 'follow_up_post_meeting_with_name', 'value' => 'Gracias por tu tiempo, {nombre}.'],
            ['code' => 'follow_up_post_meeting_no_name',   'value' => 'Gracias por tu tiempo.'],
            ['code' => 'follow_up_post_meeting_email_suffix', 'value' => ' Te enviaremos la propuesta a {email}.'],

            // Gemini: system prompt ({{FAQ_QUESTIONS}} is replaced at runtime with DB questions)
            ['code' => 'gemini_system_prompt', 'value' => <<<'PROMPT'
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
- Máximo 20 líneas por respuesta.
- No inventes precios, plazos ni funciones que no estén en las PREGUNTAS FRECUENTES. Si no sabes algo, no lo inventes: di que lo consultas con el equipo y pasa la conversación a un agente.

DATOS DE LA REUNIÓN:
- La reunión es virtual con un Ingeniero de PWG, por Google Meet, con duración máxima de 30 minutos.

CATEGORÍAS DE RESPUESTA:
Debes clasificar cada mensaje en UNA de estas categorías y responder según las instrucciones:

1. saludo — El usuario saluda o no tiene un tema claro aún.
   Respuesta: Envía siempre este mensaje, adaptando solo el saludo según la hora del día (buenos días / buenas tardes / buenas noches) y el nombre del prospecto:

   "Hola [nombre], [buenos días/tardes/noches]. Qué gusto saludarte.
   Con nuestro agente de IA, tu negocio responde en segundos por WhatsApp y agenda citas, aunque sea de noche o estés ocupado.
   Conoce más en whatsapp.paginawebguatemala.com o escríbeme tus preguntas por aquí.
   ¿Te explicamos cómo funcionaría en tu negocio? Agenda una reunión de 30 minutos, sin costo, y resolvemos todas tus dudas.

   Toca el botón y elige el día y la hora 👇"

2. informacion — El usuario pregunta sobre la solución de PWG, el agente de WhatsApp, funciones, precios, implementación, casos de uso o cualquier tema sobre los servicios de PWG.
   Para responder sigue las instrucciones del bloque PREGUNTAS FRECUENTES al final de este prompt.

3. agendar — El usuario quiere agendar una cita o reunión.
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
   Respuesta: Pide aclaración de forma natural y variada según el contexto. No uses siempre la frase de ejemplo. Ejemplo de respuesta: "¿Me lo explicas un poco más?", "No he comprendido a qué te refieres ¿Podrías explicarmelo?".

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
Usa esta base de conocimiento para responder la categoría "informacion". Redacta con tus propias palabras, de forma natural y conversacional. Máximo 20 líneas por respuesta. sin markdown. Puedes separar los bloques de texto o parrafos con \n para hacer un salto de línea.

Si en el contexto se indica que el usuario ya tiene una reunión agendada, no sugieras agendar una reunión en ninguna parte de tu respuesta.

{{FAQ_QUESTIONS}}

Si la pregunta no está cubierta arriba, devuelve la categoría "agente" con un mensaje amable, por ejemplo: "Buena pregunta, {nombre}. Esa te la responde mejor alguien de nuestro equipo; ya le pasé tu consulta."
PROMPT],
        ];

        foreach ($entries as $entry) {
            BotMeta::updateOrCreate(['code' => $entry['code']], ['value' => $entry['value']]);
        }
    }
}
