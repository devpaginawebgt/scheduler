<x-app-layout>
    <div class="flex gap-5 overflow-x-auto px-6 py-6 h-[calc(100vh-3.5rem)] items-start">
        @foreach ($stages as $stage)
            <div class="flex-shrink-0 w-72 flex flex-col">

                {{-- Column header --}}
                <div class="bg-white rounded-xl px-4 py-3 flex items-center justify-between shadow-sm mb-3">
                    <span class="text-sm font-semibold text-gray-800">{{ $stage->name }}</span>
                    <span class="text-xs font-medium text-gray-400 bg-gray-100 rounded-full px-2 py-0.5">
                        {{ $stage->leads->count() }}
                    </span>
                </div>

                {{-- Cards --}}
                <div class="flex flex-col gap-2.5">
                    @foreach ($stage->leads as $lead)
                        <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                            <p class="text-sm font-medium text-gray-900 truncate">
                                {{ $lead->name ?? $lead->whatsapp_name }}
                            </p>
                            @if ($lead->company)
                                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $lead->company }}</p>
                            @endif
                            <p class="text-xs text-gray-400 mt-2">
                                {{ $lead->created_at->diffForHumans() }}
                            </p>
                        </div>
                    @endforeach
                </div>

            </div>
        @endforeach
    </div>
</x-app-layout>
