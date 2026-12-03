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
            ['code' => 'bot_history_max',  'value' => '12'],
            ['code' => 'bot_max_msg_len',  'value' => '600'],
            ['code' => 'bot_max_bot_msgs', 'value' => '12'],

            // Handoff triggers
            ['code' => 'msg_too_long',     'value' => 'Para continuar ayudándote con tu solicitud, te pondré en contacto con uno de nuestros agentes.'],
            ['code' => 'msg_limit_reached', 'value' => 'Para dar seguimiento a tu solicitud, te comunicaré con uno de nuestros agentes.'],

            // Button reply responses
            ['code' => 'msg_messaging_consent', 'value' => 'Perfecto, te escribo mañana. Mientras tanto, el botón queda disponible si decides agendar antes.'],

            // Appointment confirmation (use {meet_url} as placeholder)
            ['code' => 'msg_appointment_confirmed_with_link', 'value' => '¡Perfecto! Te esperamos. Aquí tienes el enlace: {meet_url}'],
            ['code' => 'msg_appointment_confirmed_no_link',   'value' => '¡Perfecto! Te esperamos en la demo.'],

            // Demo meeting info
            ['code' => 'msg_demo_link',    'value' => '¿Todo listo? Aquí tienes el enlace: {meet_url}'],
            ['code' => 'msg_demo_no_link', 'value' => '¿Todo listo? Accede desde la invitación enviada a tu correo electrónico.'],

            // Handoff suffix variants
            ['code' => 'msg_handoff_during_hours_with_appt', 'value' => 'Un agente te responde en unos minutos.'],
            ['code' => 'msg_handoff_after_hours_with_appt',  'value' => 'Nuestro equipo te escribe mañana a primera hora.'],
            ['code' => 'msg_handoff_during_hours_no_appt',   'value' => 'Un agente te responde en unos minutos. Mientras tanto, si quieres, deja agendada tu demo.'],
            ['code' => 'msg_handoff_after_hours_no_appt',    'value' => 'Nuestro equipo te escribe mañana a primera hora. Mientras tanto, ¿quieres dejar agendada tu demo?'],

            // WhatsApp Flow button labels (incoming text the user sends when tapping a button)
            ['code' => 'button_agendar_demo',    'value' => 'Agendar demo'],
            ['code' => 'button_cambiar_horario', 'value' => 'Cambiar horario'],
            ['code' => 'button_escribir_manana', 'value' => 'Sí, escríbeme mañana'],
            ['code' => 'button_confirmar_demo',  'value' => 'Sí, me conecto'],
            ['code' => 'button_entrar_a_demo',   'value' => 'Entrar a la demo'],

            // Conversation origin detection (incoming text → origin code suffix)
            ['code' => 'source_meta_ad',          'value' => 'Hola, vi su anuncio y quiero saber cómo responder más rápido en WhatsApp.'],
            ['code' => 'source_landing_demo',     'value' => 'Hola, vengo de la página y quiero agendar una demo de PWG Responde.'],
            ['code' => 'source_landing_question', 'value' => 'Hola, ya vi la página y tengo una pregunta'],
            ['code' => 'source_landing_price',    'value' => 'Hola, quiero información sobre los precios de PWG Responde.'],
        ];

        foreach ($entries as $entry) {
            BotMeta::updateOrCreate(['code' => $entry['code']], ['value' => $entry['value']]);
        }
    }
}
