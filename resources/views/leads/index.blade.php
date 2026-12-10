<x-app-layout>
    <div class="2xl:max-w-400 mx-auto px-6 py-8">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Prospectos</h1>
                <p class="text-sm text-gray-500 mt-0.5" id="lead-count">{{ $leads->count() }} {{ Str::plural('prospecto', $leads->count()) }}</p>
            </div>

            {{-- Search --}}
            <div class="relative">
                <svg class="absolute left-2.5 top-2.5 h-4 w-4 text-gray-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="search-input" type="text" placeholder="Buscar..."
                    class="pl-9 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent w-64 bg-white">
            </div>
        </div>

        @if ($leads->isEmpty())
            <div class="text-center py-16 text-gray-400">
                <svg class="mx-auto mb-3 h-10 w-10 text-gray-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <p class="text-sm">No hay prospectos registrados.</p>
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
                            <th class="px-5 py-3 font-semibold">Registro</th>
                            <th class="px-5 py-3 font-semibold">Cotización</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50" id="leads-tbody">
                        @foreach ($leads as $lead)
                            @php
                                $stageBadge = match ($lead->stage->name) {
                                    'Nueva'       => 'bg-gray-100 text-gray-600',
                                    'Demo'        => 'bg-orange-100 text-orange-700',
                                    'Cotizacion'  => 'bg-blue-100 text-blue-700',
                                    'Cliente'     => 'bg-emerald-100 text-emerald-700',
                                    'Descartado'  => 'bg-red-100 text-red-700',
                                    default       => 'bg-gray-100 text-gray-600',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" data-searchable="{{ strtolower(implode(' ', array_filter([$lead->name, $lead->company, $lead->email, $lead->phone]))) }}">
                                <td class="px-5 py-3.5 font-medium text-gray-900">{{ $lead->name ?? '—' }}</td>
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
                                <td class="px-5 py-3.5 text-xs text-gray-400">{{ $lead->created_at->format('d/m/Y') }}</td>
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
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- No results row --}}
                <div id="no-results" class="hidden text-center py-10 text-sm text-gray-400">
                    No se encontraron prospectos con ese criterio.
                </div>
            </div>
        @endif

    </div>

    @if ($leads->isNotEmpty())
        <script type="module">
            const $ = window.$;
            const totalCount = {{ $leads->count() }};

            $('#search-input').on('input', function () {
                const term = $(this).val().toLowerCase().trim();
                let visible = 0;

                $('#leads-tbody tr').each(function () {
                    const text = $(this).data('searchable');
                    const match = !term || text.includes(term);
                    $(this).toggleClass('hidden', !match);
                    if (match) { visible++; }
                });

                $('#no-results').toggleClass('hidden', visible > 0);
                $('#lead-count').text(visible + ' ' + (visible === 1 ? 'prospecto' : 'prospectos'));
            });
        </script>
    @endif
</x-app-layout>
