<x-app-layout>
    <div class="flex gap-5 overflow-x-auto px-6 py-6 h-[calc(100vh-3.5rem)] items-start">
        @foreach ($stages as $stage)
            <div class="shrink-0 w-72 flex flex-col">

                {{-- Column header --}}
                <div class="{{ $stage->header_class }} rounded-xl px-4 py-3 flex items-center justify-between shadow-sm mb-3">
                    <span class="text-sm font-semibold {{ $stage->header_text_class }}">{{ $stage->name }}</span>
                    <span class="text-xs font-medium {{ $stage->header_badge_class }} rounded-full px-2 py-0.5">
                        {{ $stage->leads->count() }}
                    </span>
                </div>

                {{-- Cards --}}
                <div class="flex flex-col gap-2.5">
                    @foreach ($stage->leads as $lead)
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
                                'stage'         => $stage->name,
                                'created_at'    => $lead->created_at->format('d/m/Y'),
                            ], JSON_HEX_QUOT | JSON_HEX_APOS);
                        @endphp
                        <div class="group relative {{ $stage->card_class }} rounded-xl p-4 shadow-sm border cursor-pointer select-none"
                             data-lead-card
                             data-lead="{{ $leadJson }}">
                            <p class="text-xs text-gray-400 mt-0.5">
                                <span class="text-sm font-medium text-gray-900 truncate">{{ $lead->name }}&nbsp;</span>
                                @if ($lead->company)
                                    <span class="">·&nbsp; {{ $lead->company }}</span>
                                @endif
                            </p>

                            {{-- Badges by stage --}}

                            @if ($stage->name === 'Nueva')
                                @php
                                    $hasFollowUp = (
                                        $lead->conversation?->follow_up_2h_sent_at
                                        || $lead->conversation?->follow_up_22h_sent_at
                                        || $lead->conversation?->follow_up_3d_sent_at
                                    );

                                    $badgeBgColor = match(true) {
                                        (bool) $lead->conversation?->follow_up_3d_sent_at  => 'bg-red-400',
                                        (bool) $lead->conversation?->follow_up_22h_sent_at => 'bg-orange-400',
                                        default                                             => 'bg-zinc-400',
                                    };
                                @endphp
                                @if ($hasFollowUp)
                                    <span class="inline-block mt-1 text-[10px] font-medium {{ $badgeBgColor }} text-white rounded-full px-1.5 py-px">
                                        Sin respuesta
                                    </span>
                                @else
                                    <span class="inline-block mt-1 text-[10px] font-medium bg-sky-600 text-white rounded-full px-1.5 py-px">
                                        Chat con bot
                                    </span>
                                @endif
                            @elseif ($stage->name === 'Demo')
                                @php
                                    $isConfirmed  = $lead->appointment?->confirmed_at !== null;
                                    $badgeBgColor = $isConfirmed ? 'bg-green-600' : 'bg-orange-400';
                                    $badgeLabel   = $isConfirmed ? 'Confirmada'   : 'Sin confirmar';
                                    $isPending    = $lead->appointment?->scheduled_at?->isFuture();
                                @endphp
                                @if ($isPending)
                                    <span class="inline-block mt-1 text-[10px] font-medium {{ $badgeBgColor }} text-white rounded-full px-1.5 py-px">
                                        {{ $badgeLabel }}
                                    </span>
                                @endif
                            @endif


                            <p class="text-xs text-gray-400 mt-2">
                                {{ $lead->created_at->diffForHumans() }}
                            </p>

                            @if ($stage->name === 'Demo')
                                <div class="absolute bottom-3 right-3 flex gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button data-action-btn class="flex items-center justify-center w-7 h-7 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    </button>
                                    <button data-action-btn class="flex items-center justify-center w-7 h-7 rounded-full bg-red-500 hover:bg-red-600 text-white transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

            </div>
        @endforeach
    </div>

    {{-- Backdrop --}}
    <div id="drawer-backdrop" class="hidden fixed inset-0 bg-black/40 z-40"></div>

    {{-- Lead Drawer --}}
    <div id="lead-drawer"
         class="fixed inset-y-0 right-0 w-120 bg-white shadow-2xl z-50 flex flex-col translate-x-full transition-transform duration-300 ease-in-out">

        {{-- Header --}}
        <div class="flex items-start justify-between px-6 py-4 border-b border-gray-100 shrink-0">
            <div class="min-w-0">
                <h2 id="drawer-name" class="text-base font-semibold text-gray-900 truncate"></h2>
                <span id="drawer-stage" class="mt-1.5 inline-block text-xs font-medium px-2 py-0.5 rounded-full"></span>
            </div>
            <button id="drawer-close" class="ml-4 mt-0.5 p-1 rounded text-gray-400 hover:text-gray-600 transition-colors shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div id="drawer-body" class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
        </div>
    </div>
</x-app-layout>
