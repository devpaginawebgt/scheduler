@php
    $leadJson = json_encode([
        'id'            => $lead->id,
        'display_name'  => $lead->name,
        'phone'         => $lead->phone,
        'name'          => $lead->name,
        'company'       => $lead->company,
        'email'         => $lead->email,
        'business'      => $lead->business,
        'source'        => $lead->source,
        'messages'      => $lead->messages,
        'stage'           => $stage->name,
        'created_at'      => $lead->created_at->format('d/m/Y'),
        'quote_no_reply_at' => $lead->quote_no_reply_at,
    ], JSON_HEX_QUOT | JSON_HEX_APOS);
@endphp
<div class="group relative {{ $stage->card_class }} rounded-xl p-4 shadow-sm border cursor-pointer select-none"
     data-lead-card
     data-lead="{{ $leadJson }}">

    @if ($stage->name !== 'Nueva')
        <button data-action-btn data-action="archive"
                class="absolute top-2.5 right-2.5 p-1 rounded text-gray-300 hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity"
                title="Archivar">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
        </button>
    @endif
    <p class="text-xs text-gray-400 mt-0.5">
        <span class="text-sm font-medium text-gray-900 truncate">{{ $lead->name }}&nbsp;</span>
        @if ($lead->company)
            <span class="">·&nbsp; {{ $lead->company }}</span>
        @endif
    </p>

    {{-- Badges by stage --}}

    @if (in_array($stage->name, ['Nueva', 'Reunion']))
        @if ($lead->conversation?->state === 'handoff')
            <span class="inline-block mt-1 text-[10px] font-medium bg-red-400 text-white rounded-full px-1.5 py-px">
                Handoff
            </span>
        @else
            <span class="inline-block mt-1 text-[10px] font-medium bg-sky-600 text-white rounded-full px-1.5 py-px">
                Chat con bot
            </span>
        @endif
    @endif

    @if ($stage->name === 'Nueva')
        @php
            $hasFollowUp = (
                $lead->conversation?->follow_up_2h_sent_at
                || $lead->conversation?->follow_up_22h_sent_at
                || $lead->conversation?->follow_up_3d_sent_at
            );

            $badgeBgColor = match(true) {
                (bool) $lead->conversation?->follow_up_3d_sent_at  => 'bg-zinc-400',
                (bool) $lead->conversation?->follow_up_22h_sent_at => 'bg-zinc-400',
                default                                             => 'bg-zinc-400',
            };
        @endphp
        @if ($hasFollowUp)
            <span class="inline-block mt-1 text-[10px] font-medium {{ $badgeBgColor }} text-white rounded-full px-1.5 py-px">
                Sin respuesta
            </span>
        @endif
    @elseif ($stage->name === 'Reunion')
        @php
            $appt         = $lead->appointment;
            $isConfirmed  = $appt?->confirmed_at !== null;
            $badgeBgColor = $isConfirmed ? 'bg-green-600' : 'bg-zinc-400';
            $badgeLabel   = $isConfirmed ? 'Confirmada'   : 'Sin confirmar';
            $isPending    = $appt?->scheduled_at?->isFuture();

            // Follow-up badge: only after the meeting and only if not attended
            $followUpBadge = null;
            if (! $isPending && $appt && ! $appt->attended_at) {
                if ($appt->no_show_follow_up_sent_at) {
                    $ref      = $appt->no_show_follow_up_sent_at;
                    $diffH    = (int) $ref->diffInHours(now());
                    $diffD    = (int) $ref->diffInDays(now());
                    $timeStr  = $diffD >= 1 ? "{$diffD}d" : "{$diffH}h";
                    if ($diffH >= 1) {
                        $followUpBadge = ['color' => 'bg-orange-400', 'label' => "Seguimiento: {$timeStr}"];
                    }
                } else {
                    $ref      = $appt->reminder_2h_sent_at ?? $appt->scheduled_at;
                    $diffH    = (int) $ref->diffInHours(now());
                    $diffD    = (int) $ref->diffInDays(now());
                    $timeStr  = $diffD >= 1 ? "{$diffD}d" : "{$diffH}h";
                    if ($diffH >= 1) {
                        $followUpBadge = ['color' => 'bg-red-500', 'label' => "Seguimiento: {$timeStr}"];
                    }
                }
            }
        @endphp
        @if ($isPending)
            <span class="inline-block mt-1 text-[10px] font-medium {{ $badgeBgColor }} text-white rounded-full px-1.5 py-px" data-stage-badge>
                {{ $badgeLabel }}
            </span>
        @endif
        @if ($followUpBadge)
            <span class="inline-block mt-1 text-[10px] font-medium {{ $followUpBadge['color'] }} text-white rounded-full px-1.5 py-px">
                {{ $followUpBadge['label'] }}
            </span>
        @endif
    @elseif ($stage->name === 'Cotizacion')
        @php
            $cotizacionBadge = null;
            if (! $lead->quote_sent_at && $lead->appointment?->scheduled_at) {
                $diffH = (int) $lead->appointment->scheduled_at->diffInHours(now());
                $diffD = (int) $lead->appointment->scheduled_at->diffInDays(now());
                if ($diffH >= 3) {
                    $timeStr = $diffD >= 1 ? "{$diffD}d" : "{$diffH}h";
                    $cotizacionBadge = ['color' => 'bg-red-500', 'label' => "Seguimiento: {$timeStr}"];
                }
            } elseif ($lead->quote_sent_at) {
                if ($lead->quote_no_reply_at) {
                    $diffD = (int) $lead->quote_no_reply_at->diffInDays(now());
                    if ($diffD >= 1) {
                        $cotizacionBadge = ['color' => 'bg-orange-400', 'label' => "Seguimiento: {$diffD}d"];
                    }
                } else {
                    $diffD = (int) $lead->quote_sent_at->diffInDays(now());
                    if ($diffD >= 1) {
                        $cotizacionBadge = ['color' => 'bg-red-500', 'label' => "Seguimiento: {$diffD}d"];
                    }
                }
            }
        @endphp
        @if ($lead->quote_sent_at)
            <span class="inline-block mt-1 text-[10px] font-medium bg-blue-500 text-white rounded-full px-1.5 py-px">
                Cotización enviada
            </span>
        @endif
        @if ($cotizacionBadge)
            <span class="inline-block mt-1 text-[10px] font-medium {{ $cotizacionBadge['color'] }} text-white rounded-full px-1.5 py-px">
                {{ $cotizacionBadge['label'] }}
            </span>
        @endif
    @endif

    <p class="text-xs text-gray-400 mt-2">
        {{ $lead->created_at->diffForHumans() }}
    </p>

    @if ($stage->name === 'Reunion')
        <div class="absolute bottom-3 right-3 flex gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
            <button data-action-btn data-action="attend" class="p-1.5 rounded-md bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </button>
            <button data-action-btn data-action="no-show"
                    @if ($appt?->no_show_follow_up_sent_at) disabled @endif
                    class="p-1.5 rounded-md text-white text-xs font-medium transition-colors {{ $appt?->no_show_follow_up_sent_at ? 'bg-red-300 cursor-not-allowed' : 'bg-red-500 hover:bg-red-600' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    @elseif ($stage->name === 'Cotizacion')
        <div class="absolute bottom-3 right-3 flex gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
            @if (!$lead->quote_sent_at)
                <button data-action-btn data-action="quote-sent" class="flex items-center gap-1 px-2 py-1 rounded-md bg-blue-500 hover:bg-blue-600 text-white text-xs font-medium transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </button>
            @endif
            <button data-action-btn data-action="client" class="p-1.5 rounded-md bg-emerald-500 hover:bg-emerald-600 text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </button>
            @if ($lead->quote_sent_at)
                <button data-action-btn data-action="no-client" class="p-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            @endif
        </div>
    @endif
</div>
