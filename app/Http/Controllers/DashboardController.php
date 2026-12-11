<?php

namespace App\Http\Controllers;

use App\Models\BotConversation;
use App\Models\Lead;
use App\Models\Stage;
use App\Services\ChatwootApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stages = Stage::with(['leads' => fn ($q) => $q->whereNull('archived_at')->with(['conversation', 'appointment'])->orderByDesc('created_at')])
            ->orderBy('position')
            ->get();

        return view('dashboard', compact('stages'));
    }

    public function lead(Lead $lead): JsonResponse
    {
        $lead->load(['appointment', 'conversation.messages' => fn ($q) => $q->orderBy('created_at')]);

        $appointment = null;
        if ($lead->appointment) {
            $appt = $lead->appointment;
            $tz = config('whatsapp.flow_timezone', 'America/Guatemala');

            $appointment = [
                'scheduled_at' => $appt->scheduled_at?->shiftTimezone($tz)->locale('es')->isoFormat('dddd D [de] MMMM [a las] H:mm'),
                'scheduled_at_iso' => $appt->scheduled_at?->shiftTimezone($tz)->toIso8601String(),
                'confirmed' => ! is_null($appt->confirmed_at),
                'meet_url' => $appt->meet_url,
                'notes' => $appt->notes,
            ];
        }

        $messages = $lead->conversation?->messages->map(fn ($msg) => [
            'role' => $msg->role,
            'text' => $msg->text,
            'created_at' => $msg->created_at->locale('es')->isoFormat('D MMM, H:mm'),
        ]);

        return response()->json([
            'appointment' => $appointment,
            'messages' => $messages,
        ]);
    }

    public function attend(Lead $lead, ChatwootApiService $chatwoot): JsonResponse
    {
        $stage = Stage::where('name', 'Cotizacion')->firstOrFail();

        $lead->update(['stage_id' => $stage->id]);
        $lead->appointment?->update(['attended_at' => now()]);

        if ($lead->appointment) {
            $conv = BotConversation::where('chatwoot_conversation_id', $lead->appointment->chatwoot_conversation_id)->first();
            if ($conv && ! $conv->isHandedOff()) {
                $chatwoot->handoff($lead->appointment->chatwoot_conversation_id, 'Reunión atendida.');
                $conv->update(['state' => 'handoff']);
            }
        }

        Log::info('Lead marked as attended', ['lead_id' => $lead->id, 'appointment_id' => $lead->appointment_id]);

        $lead->load(['conversation', 'appointment']);

        $html = view('partials.lead-card', compact('lead', 'stage'))->render();

        return response()->json(['html' => $html]);
    }

    public function quoteSent(Lead $lead): JsonResponse
    {
        $lead->update(['quote_sent_at' => now()]);
        $lead->load(['stage', 'conversation', 'appointment']);

        $html = view('partials.lead-card', ['lead' => $lead, 'stage' => $lead->stage])->render();

        return response()->json(['html' => $html]);
    }

    public function markAsClient(Lead $lead): JsonResponse
    {
        return $this->moveToStage($lead, 'Cliente');
    }

    public function noShow(Lead $lead, ChatwootApiService $chatwoot): JsonResponse
    {
        $appointment = $lead->appointment;

        if ($appointment && $lead->phone) {
            $chatwoot->sendDemoNotAttendedTemplate(
                $appointment->chatwoot_conversation_id,
                $lead->phone,
                $lead->name,
            );
            $appointment->update(['no_show_follow_up_sent_at' => now()]);
        }

        $lead->load(['stage', 'conversation', 'appointment']);

        $html = view('partials.lead-card', ['lead' => $lead, 'stage' => $lead->stage])->render();

        return response()->json(['html' => $html]);
    }

    public function quoteNoReply(Lead $lead): JsonResponse
    {
        $lead->update(['quote_no_reply_at' => now()]);
        $lead->load(['stage', 'conversation', 'appointment']);

        $html = view('partials.lead-card', ['lead' => $lead, 'stage' => $lead->stage])->render();

        return response()->json(['html' => $html]);
    }

    public function discard(Lead $lead): JsonResponse
    {
        return $this->moveToStage($lead, 'Descartado');
    }

    public function archive(Lead $lead): JsonResponse
    {
        $lead->archive('Archivada manualmente desde el dashboard.');

        return response()->json(['ok' => true]);
    }

    public function unarchive(Lead $lead): JsonResponse
    {
        $lead->update(['archived_at' => null]);

        return response()->json(['ok' => true]);
    }

    private function moveToStage(Lead $lead, string $stageName): JsonResponse
    {
        $stage = Stage::where('name', $stageName)->firstOrFail();

        $lead->update(['stage_id' => $stage->id, 'resolved_at' => now()]);
        $lead->load(['conversation', 'appointment']);

        $html = view('partials.lead-card', compact('lead', 'stage'))->render();

        return response()->json(['html' => $html]);
    }
}
