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
                'answer' => 'El plan base es Q300 al mes + IVA por 1,000 mensajes. Incluye soporte regional y capacitación virtual. La reunión no tiene costo: el ingeniero revisa cuántos mensajes recibes y te recomienda el plan ideal.

Dato adicional (solo si el usuario pide ver más planes, opciones o combos de mensajes): También tenemos combos de 5,000 mensajes (Q1,400 + IVA) y 10,000 mensajes (Q2,400 + IVA), lo que sale entre 3 y 3.75 centavos de dólar por mensaje.',
            ],
            [
                'question' => '¿Cuál es el precio por la configuración del servicio?',
                'answer' => 'El trabajo del ingeniero se cobra por hora, Q150 + IVA. En la reunión analizamos tu caso y te decimos cuántas horas necesita tu implementación.',
            ],
            // [
            //     'question' => '¿Cómo se compara con el agente de IA de Meta?',
            //     'answer' => 'Según nuestros cálculos, el agente de IA de Meta sale alrededor de 4 a 5 centavos de dólar por mensaje porque cobra por uso de IA. PWG Responde sale entre 3 y 3.75 centavos, con soporte regional incluido. En la demo te mostramos la comparación con detalle.',
            // ],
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
                'answer' => 'Sí. Podemos conectar el agente a tu número actual, el que tus clientes ya tienen guardado, o usar uno nuevo. En la reunión el ingeniero revisa contigo la mejor opción.',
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
                'answer' => 'Se puede conectar con Google Calendar, CRM, ERP o inventario según lo que uses. Eso se define en la configuración inicial. El trabajo del ingeniero se cobra por hora (Q150 + IVA); en la reunión te decimos cuántas horas necesita tu caso.',
            ],
            [
                'question' => '¿Dan soporte?',
                'answer' => 'Sí. Tenemos un equipo de soporte regional en operación y capacitamos a tu equipo de forma virtual.',
            ],
        ];

        foreach ($questions as $data) {
            Question::updateOrCreate(['question' => $data['question']], ['answer' => $data['answer']]);
        }
    }
}
