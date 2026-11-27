<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            [
                'question' => '¿Cuánto cuesta?',
                'answer' => 'Los planes empiezan desde Q300 al mes + IVA por 1,000 mensajes. Por mensaje sale más económico que otros agentes de IA para WhatsApp: entre 3 y 3.75 centavos de dólar, y cuentas con soporte regional y capacitación virtual. La demo no tiene costo: ahí el ingeniero revisa cuántos mensajes recibes y te dice qué plan te conviene. ¿La agendamos? + botón Agendar demo. (Si el prospecto pide más detalle, el agente da los otros combos: 5,000 mensajes Q1,400 y 10,000 mensajes Q2,400, + IVA; y si pregunta por la configuración: el trabajo del ingeniero se cobra por hora, Q150 + IVA, y en la demo se define cuántas horas necesita su caso.) (El agente no nombra a Meta por iniciativa propia. Si el prospecto pregunta directo por el agente de IA de Meta, responde con honestidad: según nuestros cálculos ese sale alrededor de 4 a 5 centavos de dólar por mensaje, porque cobra por uso de IA, y en la demo se lo mostramos con detalle.)',
            ],
            [
                'question' => '¿Cómo funciona?',
                'answer' => 'Un agente de IA responde a tus clientes en segundos, las 24 horas, y cuando alguien pide una persona pasa la conversación a tu equipo. También puede agendar citas sin salir de WhatsApp.',
            ],
            [
                'question' => '¿Me pueden bloquear el número?',
                'answer' => 'Trabajamos con la API oficial de WhatsApp, bajo las políticas de Meta. Eso baja mucho el riesgo comparado con apps no oficiales. También te ayudamos a cuidar la calidad de tus mensajes.',
            ],
            [
                'question' => '¿Puedo usar mi número actual?',
                'answer' => 'Sí. Podemos conectar el agente a tu número actual, el que tus clientes ya tienen guardado, o usar uno nuevo. En la demo el ingeniero revisa contigo la mejor opción.',
            ],
            [
                'question' => '¿Cuánto tarda la implementación?',
                'answer' => 'Depende de lo que necesites conectar; el ingeniero te da el tiempo exacto después de analizar tu negocio.',
            ],
            [
                'question' => '¿Qué pasa si un cliente quiere hablar con una persona?',
                'answer' => 'La conversación pasa a tu equipo en una bandeja central, con todo el historial.',
            ],
            [
                'question' => '¿Se conecta con mi sistema?',
                'answer' => 'Se puede conectar con Google Calendar, CRM, ERP o inventario según lo que uses. Eso se define en la configuración inicial. El trabajo del ingeniero se cobra por hora (Q150 + IVA); en la demo te decimos cuántas horas necesita tu caso.',
            ],
            [
                'question' => '¿Dan soporte?',
                'answer' => 'Sí. Tenemos un equipo de soporte regional en operación y capacitamos a tu equipo de forma virtual.',
            ],
        ];

        foreach ($questions as $data) {
            Question::create($data);
        }
    }
}
