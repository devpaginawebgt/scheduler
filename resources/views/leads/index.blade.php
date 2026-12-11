<x-app-layout>
    <div class="2xl:max-w-400 mx-auto px-6 py-8">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">{{ $showArchived ? 'Prospectos Archivados' : 'Prospectos' }}</h1>
                <p class="text-sm text-gray-500 mt-0.5" id="lead-count">
                    {{ $leads->count() }} {{ $showArchived ? 'archivado' . ($leads->count() !== 1 ? 's' : '') : Str::plural('prospecto', $leads->count()) }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                {{-- View toggle --}}
                <div class="flex gap-1 bg-gray-100 p-1 rounded-lg">
                    <a href="{{ route('leads.index') }}"
                       class="{{ !$showArchived ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700' }} px-3 py-1.5 text-sm font-medium rounded-md transition-colors">
                        Activos
                    </a>
                    <a href="{{ route('leads.index', ['archived' => 1]) }}"
                       class="{{ $showArchived ? 'bg-red-500 shadow-sm text-white' : 'text-gray-500 hover:text-gray-700' }} px-3 py-1.5 text-sm font-medium rounded-md transition-colors">
                        Archivados
                    </a>
                </div>

                {{-- Search --}}
                <div class="relative">
                    <svg class="absolute left-2.5 top-2.5 h-4 w-4 text-gray-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input id="search-input" type="text" placeholder="Buscar..."
                        class="pl-9 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent w-64 bg-white">
                </div>
            </div>
        </div>

        @if ($leads->isEmpty())
            <div class="text-center py-16 text-gray-400">
                <svg class="mx-auto mb-3 h-10 w-10 text-gray-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <p class="text-sm">{{ $showArchived ? 'No hay prospectos archivados.' : 'No hay prospectos registrados.' }}</p>
            </div>
        @else
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-sm text-left text-gray-600" id="leads-table">
                    <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nombre</th>
                            <th class="px-5 py-3 font-semibold">Empresa</th>
                            <th class="px-5 py-3 font-semibold">Contacto</th>
                            <th class="px-5 py-3 font-semibold">Stage</th>
                            <th class="px-5 py-3 font-semibold">Reunion</th>
                            <th class="px-5 py-3 font-semibold">Último mensaje</th>
                            <th class="px-5 py-3 font-semibold">Cotización</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50" id="leads-tbody">
                        @foreach ($leads as $lead)
                            @php
                                $stageBadge = match ($lead->stage->name) {
                                    'Nueva'       => 'bg-gray-100 text-gray-600',
                                    'Reunion'        => 'bg-orange-100 text-orange-700',
                                    'Cotizacion'  => 'bg-blue-100 text-blue-700',
                                    'Cliente'     => 'bg-emerald-100 text-emerald-700',
                                    'Descartado'  => 'bg-red-100 text-red-700',
                                    default       => 'bg-gray-100 text-gray-600',
                                };

                                $leadJson = json_encode([
                                    'id'                => $lead->id,
                                    'display_name'      => $lead->name,
                                    'name'              => $lead->name,
                                    'phone'             => $lead->phone,
                                    'company'           => $lead->company,
                                    'email'             => $lead->email,
                                    'business'          => $lead->business,
                                    'source'            => $lead->source,
                                    'messages'          => $lead->messages,
                                    'stage'             => $lead->stage->name,
                                    'created_at'        => $lead->created_at->format('d/m/Y'),
                                    'quote_no_reply_at' => $lead->quote_no_reply_at,
                                ], JSON_HEX_QUOT | JSON_HEX_APOS);
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" data-searchable="{{ strtolower(implode(' ', array_filter([$lead->name, $lead->company, $lead->email, $lead->phone]))) }}">
                                <td class="px-5 py-3.5 font-medium text-gray-900">
                                    <div class="flex items-center gap-2">
                                        {{ $lead->name ?? '—' }}
                                        @if ($showArchived)
                                            <span class="text-[10px] font-medium bg-red-100 text-red-500 rounded-full px-1.5 py-px">Archivada</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-gray-500">{{ $lead->company ?? '—' }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($lead->email)
                                        <div class="text-gray-700">{{ $lead->email }}</div>
                                    @endif
                                    @if ($lead->phone)
                                        <div class="text-xs text-gray-400 mt-0.5">{{ $lead->phone }}</div>
                                    @endif
                                    @if (!$lead->email && !$lead->phone)
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $stageBadge }}">
                                        {{ $lead->stage->name }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-400">
                                    {{ $lead->appointment?->scheduled_at
                                        ? $lead->appointment->scheduled_at->setTimezone(config('whatsapp.flow_timezone', 'America/Guatemala'))->format('d/m/Y g:i A')
                                        : '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-400">
                                    {{ $lead->conversation?->latestMessage?->created_at->diffForHumans() ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($lead->quote_sent_at)
                                        <span class="inline-flex items-center gap-1 text-xs text-emerald-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            {{ $lead->quote_sent_at->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="text-gray-300 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-1">
                                        <button data-open-drawer data-lead="{{ $leadJson }}"
                                                class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors"
                                                title="Ver prospecto">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                        @if ($showArchived)
                                            <button data-unarchive-row data-lead="{{ $leadJson }}"
                                                    class="p-1.5 rounded-lg hover:bg-emerald-50 text-gray-400 hover:text-emerald-600 transition-colors"
                                                    title="Desarchivar">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24">
                                                    <path d="M0 0h24v24H0z" fill="none" />
                                                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                                                        <path d="M9 14L4 9l5-5" />
                                                        <path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11" />
                                                    </g>
                                                </svg>
                                            </button>
                                        @else
                                            <button data-archive-row data-lead="{{ $leadJson }}"
                                                    class="p-1.5 rounded-lg hover:bg-red-50 text-gray-400 hover:text-red-500 transition-colors"
                                                    title="Archivar">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div id="no-results" class="hidden text-center py-10 text-sm text-gray-400">
                    No se encontraron prospectos con ese criterio.
                </div>
            </div>
        @endif

    </div>

    {{-- Backdrop --}}
    <div id="drawer-backdrop" class="hidden fixed inset-0 bg-black/40 z-40"></div>

    {{-- Lead Drawer --}}
    <div id="lead-drawer"
         class="fixed inset-y-0 right-0 w-120 bg-white shadow-2xl z-50 flex flex-col translate-x-full transition-transform duration-300 ease-in-out">

        <div class="flex items-start justify-between px-6 py-4 border-b border-gray-100 shrink-0">
            <div class="min-w-0 flex flex-col">
                <h2 id="drawer-name" class="text-base font-semibold text-gray-900 truncate"></h2>
                <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                    <span id="drawer-stage" class="inline-block text-xs font-medium px-2 py-0.5 rounded-full"></span>
                    <span id="drawer-archived-badge" class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-red-100 text-red-500">Archivada</span>
                </div>
            </div>
            <button id="drawer-close" class="ml-4 mt-0.5 p-1 rounded text-gray-400 hover:text-gray-600 transition-colors shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div id="drawer-body" class="flex-1 overflow-y-auto px-6 py-5 space-y-5"></div>
    </div>

    @if (!$showArchived)
        <x-modal name="archive-confirm" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-base font-semibold text-gray-900">¿Archivar prospecto?</h3>
                <p class="mt-2 text-sm text-gray-600">
                    <span id="archive-lead-name" class="font-medium"></span> dejará de aparecer en el listado. Podrás desarchivarlo más adelante.
                </p>
                <div class="mt-5 flex justify-end gap-3">
                    <button data-modal-close="archive-confirm"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancelar
                    </button>
                    <button id="archive-confirm-btn"
                            class="px-4 py-2 text-sm font-medium text-white bg-red-500 rounded-lg hover:bg-red-600 transition-colors">
                        Archivar
                    </button>
                </div>
            </div>
        </x-modal>
    @else
        <x-modal name="unarchive-confirm" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-base font-semibold text-gray-900">¿Desarchivar prospecto?</h3>
                <p class="mt-2 text-sm text-gray-600">
                    <span id="unarchive-lead-name" class="font-medium"></span> volverá a aparecer en el listado de activas.
                </p>
                <div class="mt-5 flex justify-end gap-3">
                    <button data-modal-close="unarchive-confirm"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancelar
                    </button>
                    <button id="unarchive-confirm-btn"
                            class="px-4 py-2 text-sm font-medium text-white bg-emerald-500 rounded-lg hover:bg-emerald-600 transition-colors">
                        Desarchivar
                    </button>
                </div>
            </div>
        </x-modal>
    @endif

    <script>
        window.stageColors   = @json($stageColors);
        window.isArchivedView = {{ $showArchived ? 'true' : 'false' }};
    </script>

    @if ($leads->isNotEmpty())
        <script type="module">
            const $ = window.$;
            let pendingRowArchive = null;

            // ── Search ──────────────────────────────────────────────────────────
            $('#search-input').on('input', function () {
                const term = $(this).val().toLowerCase().trim();
                let visible = 0;

                $('#leads-tbody tr').each(function () {
                    const match = !term || $(this).data('searchable').includes(term);
                    $(this).toggleClass('hidden', !match);
                    if (match) { visible++; }
                });

                $('#no-results').toggleClass('hidden', visible > 0);
                const label = window.isArchivedView
                    ? (visible === 1 ? 'archivado' : 'archivados')
                    : (visible === 1 ? 'prospecto' : 'prospectos');
                $('#lead-count').text(`${visible} ${label}`);
            });

            // ── Drawer: "Archivada" badge ────────────────────────────────────────
            // Fires AFTER app.js openDrawer() because this script loads later.
            $(document).on('click', '[data-open-drawer]', function () {
                $('#drawer-archived-badge').toggleClass('hidden', !window.isArchivedView);
            });

            // ── Archive ──────────────────────────────────────────────────────────
            $(document).on('click', '[data-archive-row]', function (e) {
                e.stopPropagation();
                const $btn = $(this);
                const lead = $btn.data('lead');
                pendingRowArchive = { $btn, $row: $btn.closest('tr'), url: `/dashboard/leads/${lead.id}/archive` };
                $('#archive-lead-name').text(lead.display_name || lead.name);
                $(window).trigger('open-modal', ['archive-confirm']);
            });

            $(document).on('click', '#archive-confirm-btn', function () {
                if (! pendingRowArchive) return;
                const { $btn, $row, url } = pendingRowArchive;
                pendingRowArchive = null;
                $(window).trigger('close-modal', ['archive-confirm']);
                $btn.prop('disabled', true);
                $.ajax({
                    url,
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function () { removeRow($row); },
                    error: function () { $btn.prop('disabled', false); },
                });
            });

            // ── Unarchive ────────────────────────────────────────────────────────
            let pendingRowUnarchive = null;

            $(document).on('click', '[data-unarchive-row]', function (e) {
                e.stopPropagation();
                const $btn = $(this);
                const lead = $btn.data('lead');
                pendingRowUnarchive = { $btn, $row: $btn.closest('tr'), url: `/dashboard/leads/${lead.id}/unarchive` };
                $('#unarchive-lead-name').text(lead.display_name || lead.name);
                $(window).trigger('open-modal', ['unarchive-confirm']);
            });

            $(document).on('click', '#unarchive-confirm-btn', function () {
                if (! pendingRowUnarchive) return;
                const { $btn, $row, url } = pendingRowUnarchive;
                pendingRowUnarchive = null;
                $(window).trigger('close-modal', ['unarchive-confirm']);
                $btn.prop('disabled', true);
                $.ajax({
                    url,
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function () { removeRow($row); },
                    error: function () { $btn.prop('disabled', false); },
                });
            });

            function removeRow($row) {
                $row.fadeOut(200, function () {
                    $(this).remove();
                    const remaining = $('#leads-tbody tr:visible').length;
                    const label = window.isArchivedView
                        ? (remaining === 1 ? 'archivado' : 'archivados')
                        : (remaining === 1 ? 'prospecto' : 'prospectos');
                    $('#lead-count').text(`${remaining} ${label}`);
                    if (remaining === 0) { $('#no-results').removeClass('hidden'); }
                });
            }
        </script>
    @endif
</x-app-layout>
