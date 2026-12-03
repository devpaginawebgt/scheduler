<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\BotMeta;
use App\Models\Lead;
use App\Models\Stage;
use App\Services\CalendarService;
use App\Services\ChatwootApiService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessFlowSubmissionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $chatwootConvId,
        private readonly string $phone,
        private readonly string $name,
        private readonly array $responseJson,
    ) {}

    public function handle(ChatwootApiService $chatwoot, CalendarService $calendar): void
    {
        $scheduledAt = $this->responseJson['hora'] ?? '';

        $mensajesMap = BotMeta::allWithPrefix('flow_mensajes_')
            ->mapWithKeys(fn ($v, $k) => [substr($k, strlen('flow_mensajes_')) => $v]);

        $appointment = Appointment::create([
            'chatwoot_conversation_id' => $this->chatwootConvId,
            'phone' => $this->phone,
            'name' => $this->responseJson['nombre'] ?? $this->name,
            'company' => $this->responseJson['empresa'] ?? null,
            'email' => $this->responseJson['correo'] ?? null,
            'notes' => $mensajesMap[$this->responseJson['mensajes'] ?? ''] ?? null,
            'scheduled_at' => $scheduledAt,
        ]);

        $conv = $this->updateLead($appointment);

        $eventLink = $this->createCalendarEvent($calendar, $appointment);

        $confirmation = $this->buildConfirmation((string) $scheduledAt, $appointment->email, $eventLink);
        $chatwoot->send($this->chatwootConvId, $confirmation);

        if ($conv) {
            BotMessage::create([
                'bot_conversation_id' => $conv->id,
                'role' => 'bot',
                'text' => $confirmation,
                'category' => 'appointment_confirmation',
            ]);
        }
    }

    private function updateLead(Appointment $appointment): ?BotConversation
    {
        $conv = BotConversation::where('chatwoot_conversation_id', $this->chatwootConvId)->first();

        if (! $conv) {
            return null;
        }

        $consent = $this->responseJson['acepta_mensajes'] ?? null;
        $consentBool = is_bool($consent) ? $consent : ($consent === 'true');

        $demoStageId = Stage::where('name', 'Demo')->value('id');

        $leadUpdates = [
            'company' => $appointment->company,
            'email' => $appointment->email,
            'appointment_id' => $appointment->id,
            'stage_id' => $demoStageId,
        ];

        if ($nombre = $this->responseJson['nombre'] ?? null) {
            $leadUpdates['name'] = $nombre;
        }

        Lead::where('conversation_id', $conv->id)->update($leadUpdates);

        BotMessage::create([
            'bot_conversation_id' => $conv->id,
            'role' => 'user',
            'text' => $this->buildFlowResponseText($appointment),
            'category' => 'flow_response',
        ]);

        if ($consentBool) {
            $conv->update([
                'messaging_consent' => true,
                'messaging_consent_at' => now(),
            ]);
        }

        return $conv;
    }

    private function createCalendarEvent(CalendarService $calendar, Appointment $appointment): ?string
    {
        try {
            $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
            $start = Carbon::parse($appointment->scheduled_at)->shiftTimezone($tz);
            $end = $start->copy()->addMinutes((int) BotMeta::get('calendar_event_duration_minutes', 30));

            $attendees = [config('whatsapp.booking_host_email')];
            if ($appointment->email) {
                $attendees[] = $appointment->email;
            }

            $event = $calendar->createEvent([
                'title' => BotMeta::get('calendar_event_title_prefix').($appointment->company ?? $appointment->name),
                'start' => $start,
                'end' => $end,
                'description' => $this->buildEventDescription($appointment),
                'location' => null,
                'meet' => true,
                'attendees' => $attendees,
            ]);

            $meetUrl = $event->googleEvent->getHangoutLink() ?? null;
            if ($meetUrl) {
                $appointment->update(['meet_url' => $meetUrl]);
            }

            return $meetUrl;
        } catch (\Throwable $e) {
            Log::error('ProcessFlowSubmissionJob: failed to create calendar event', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function buildEventDescription(Appointment $appointment): string
    {
        $lines = [];

        if ($appointment->company) {
            $lines[] = 'Empresa: '.$appointment->company;
        }

        if ($appointment->email) {
            $lines[] = 'Correo: '.$appointment->email;
        }

        if ($appointment->phone) {
            $lines[] = 'Teléfono: '.$appointment->phone;
        }

        if ($appointment->notes) {
            $lines[] = 'Notas: '.$appointment->notes;
        }

        return implode("\n", $lines);
    }

    private function buildConfirmation(string $scheduledAt, ?string $email, ?string $eventLink): string
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $dt = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $scheduledAt, $tz);
        $firstName = $this->firstName();

        if (! $dt) {
            return str_replace('{first_name}', $firstName, BotMeta::get('flow_confirmation_fallback'));
        }

        $dateFmt = $dt->locale('es')->isoFormat('dddd D [de] MMMM');
        $timeFmt = $this->formatTime($dt);

        $parts = [
            str_replace(
                ['{first_name}', '{date}', '{time}'],
                [$firstName, $dateFmt, $timeFmt],
                BotMeta::get('flow_confirmation_base')
            ),
        ];

        if ($email && $eventLink) {
            $parts[] = str_replace(
                ['{email}', '{event_link}'],
                [$email, $eventLink],
                BotMeta::get('flow_confirmation_invite_and_link')
            );
        } elseif ($email) {
            $parts[] = str_replace('{email}', $email, BotMeta::get('flow_confirmation_invite_only'));
        } elseif ($eventLink) {
            $parts[] = str_replace('{event_link}', $eventLink, BotMeta::get('flow_confirmation_link_only'));
        }

        $parts[] = BotMeta::get('flow_confirmation_cta');

        return implode(' ', $parts);
    }

    private function buildFlowResponseText(Appointment $appointment): string
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $lines = ['Respuesta de flow'];

        if ($appointment->name) {
            $lines[] = "Nombre: {$appointment->name}";
        }
        if ($appointment->company) {
            $lines[] = "Empresa: {$appointment->company}";
        }
        if ($appointment->email) {
            $lines[] = "Correo: {$appointment->email}";
        }
        if ($appointment->notes) {
            $lines[] = "Mensajes por día: {$appointment->notes}";
        }
        if ($appointment->scheduled_at) {
            $lines[] = 'Fecha agendada: '.$appointment->scheduled_at->shiftTimezone($tz)->format('d/m/Y H:i');
        }

        $consent = $this->responseJson['acepta_mensajes'] ?? null;
        $consentBool = is_bool($consent) ? $consent : ($consent === 'true');
        $lines[] = 'Acepta mensajes: '.($consentBool ? 'Sí' : 'No');

        return implode("\n", $lines);
    }

    private function firstName(): string
    {
        $first = explode(' ', trim($this->name))[0] ?? '';

        return preg_match('/^\p{L}/u', $first) ? $first : $this->name;
    }

    private function formatTime(CarbonImmutable $dt): string
    {
        $hour = (int) $dt->format('h');
        $minutes = $dt->format('i');
        $ampm = $dt->format('A') === 'AM' ? 'a. m.' : 'p. m.';

        return "{$hour}:{$minutes} $ampm";
    }
}
