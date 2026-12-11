<x-app-layout>
    <div class="flex gap-5 overflow-x-auto px-6 py-6 h-[calc(100vh-3.5rem)] items-start">
        @foreach ($stages as $stage)
            <div class="flex-1 min-w-64 flex flex-col" data-stage="{{ $stage->name }}">

                {{-- Column header --}}
                <div class="{{ $stage->header_class }} rounded-xl px-4 py-3 flex items-center justify-between shadow-sm mb-3">
                    <span class="text-sm font-semibold {{ $stage->header_text_class }}">{{ $stage->name }}</span>
                    <span class="text-xs font-medium {{ $stage->header_badge_class }} rounded-full px-2 py-0.5" data-stage-count>
                        {{ $stage->leads->count() }}
                    </span>
                </div>

                {{-- Cards --}}
                <div class="flex flex-col gap-2.5" data-stage-cards>
                    @foreach ($stage->leads as $lead)
                        @include('partials.lead-card', ['lead' => $lead, 'stage' => $stage])
                    @endforeach
                </div>

            </div>
        @endforeach
    </div>

    {{-- Stage badge colors passed to JS --}}
    <script>window.stageColors = @json($stages->pluck('header_badge_class', 'name'));</script>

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

    {{-- Toast notification --}}
    <div id="app-toast"
         class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-50 px-4 py-3 rounded-lg shadow-lg bg-gray-800 text-white text-sm font-medium max-w-sm text-center pointer-events-none">
    </div>

    <x-modal name="archive-confirm" maxWidth="sm">
        <div class="p-6">
            <h3 class="text-base font-semibold text-gray-900">¿Archivar prospecto?</h3>
            <p class="mt-2 text-sm text-gray-600">
                <span id="archive-lead-name" class="font-medium"></span> dejará de aparecer en el dashboard. Podrás desarchivarla más adelante.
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

    <x-modal name="no-show-confirm" maxWidth="sm">
        <div class="p-6">
            <h3 class="text-base font-semibold text-gray-900">¿Enviar recordatorio?</h3>
            <p class="mt-2 text-sm text-gray-600">
                Se enviará un mensaje de WhatsApp a <span id="no-show-lead-name" class="font-medium"></span>
                indicando que no se conectó y ofreciéndole reagendar.
            </p>
            <div class="mt-5 flex justify-end gap-3">
                <button data-modal-close="no-show-confirm"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                    Cancelar
                </button>
                <button id="no-show-confirm-btn"
                        class="px-4 py-2 text-sm font-medium text-white bg-red-500 rounded-lg hover:bg-red-600 transition-colors">
                    Enviar recordatorio
                </button>
            </div>
        </div>
    </x-modal>
</x-app-layout>
