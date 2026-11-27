<x-app-layout>
    <div class="flex gap-5 overflow-x-auto px-6 py-6 h-[calc(100vh-3.5rem)] items-start">
        @foreach ($stages as $stage)
            @php
                $headerClass = match($stage->name) {
                    'Demo'       => 'bg-orange-100',
                    'Cotizacion' => 'bg-blue-100',
                    'Cliente'    => 'bg-emerald-100',
                    'Descartado' => 'bg-red-100',
                    default      => 'bg-white',
                };
                $headerTextClass = match($stage->name) {
                    'Demo'       => 'text-orange-800',
                    'Cotizacion' => 'text-blue-800',
                    'Cliente'    => 'text-emerald-800',
                    'Descartado' => 'text-red-500',
                    default      => 'text-gray-800',
                };
                $headerBadgeClass = match($stage->name) {
                    'Demo'       => 'bg-orange-200 text-orange-700',
                    'Cotizacion' => 'bg-blue-200 text-blue-700',
                    'Cliente'    => 'bg-emerald-200 text-emerald-700',
                    'Descartado' => 'bg-red-300 text-red-500',
                    default      => 'bg-gray-100 text-gray-400',
                };
                $cardClass = match($stage->name) {
                    'Demo'       => 'bg-orange-50 border-orange-100',
                    'Cotizacion' => 'bg-blue-50 border-blue-100',
                    'Cliente'    => 'bg-emerald-50 border-emerald-100',
                    'Descartado' => 'bg-red-100 border-red-200',
                    default      => 'bg-white border-gray-100',
                };
            @endphp
            <div class="shrink-0 w-72 flex flex-col">

                {{-- Column header --}}
                <div class="{{ $headerClass }} rounded-xl px-4 py-3 flex items-center justify-between shadow-sm mb-3">
                    <span class="text-sm font-semibold {{ $headerTextClass }}">{{ $stage->name }}</span>
                    <span class="text-xs font-medium {{ $headerBadgeClass }} rounded-full px-2 py-0.5">
                        {{ $stage->leads->count() }}
                    </span>
                </div>

                {{-- Cards --}}
                <div class="flex flex-col gap-2.5">
                    @foreach ($stage->leads as $lead)
                        @php
                            $leadJson = json_encode([
                                'id'            => $lead->id,
                                'display_name'  => $lead->name ?? $lead->whatsapp_name,
                                'whatsapp_name' => $lead->whatsapp_name,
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
                        <div class="group relative {{ $cardClass }} rounded-xl p-4 shadow-sm border cursor-pointer select-none"
                             data-lead-card
                             data-lead="{{ $leadJson }}">
                            <p class="text-sm font-medium text-gray-900 truncate">
                                {{ $lead->name ?? $lead->whatsapp_name }}
                            </p>
                            @if ($lead->company)
                                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $lead->company }}</p>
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
         class="fixed inset-y-0 right-0 w-96 bg-white shadow-2xl z-50 flex flex-col translate-x-full transition-transform duration-300 ease-in-out">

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
