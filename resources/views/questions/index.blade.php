<x-app-layout>
    <div class="2xl:max-w-400 mx-auto px-6 py-8">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Preguntas frecuentes</h1>
                <p class="text-sm text-gray-500 mt-0.5">{{ $questions->count() }} {{ Str::plural('pregunta', $questions->count()) }}</p>
            </div>
            <button data-create-question
                class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Agregar pregunta
            </button>
        </div>

        {{-- Questions list --}}
        @if ($questions->isEmpty())
            <div class="text-center py-16 text-gray-400">
                <svg class="mx-auto mb-3 h-10 w-10 text-gray-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm">No hay preguntas todavía.</p>
            </div>
        @else
            <div class="flex flex-col gap-3">
                @foreach ($questions as $question)
                    <div class="group bg-white rounded-xl px-5 py-4 shadow-sm border border-gray-100">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900">{{ $question->question }}</p>
                                <p class="text-sm text-gray-500 mt-1.5 leading-relaxed whitespace-pre-wrap">{{ $question->answer }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button
                                    data-edit-question
                                    data-url="{{ route('questions.update', $question) }}"
                                    data-payload="{{ json_encode(['question' => $question->question, 'answer' => $question->answer]) }}"
                                    class="flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-700 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                <button
                                    data-delete-question
                                    data-url="{{ route('questions.destroy', $question) }}"
                                    class="flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 text-red-400 hover:text-red-600 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>

    {{-- Create / Edit modal --}}
    <x-modal name="question-form" maxWidth="lg">
        <div class="p-6">
            <h3 id="qf-title" class="text-base font-semibold text-gray-900 mb-4"></h3>

            <form id="qf-form" class="space-y-4">
                <div>
                    <label for="qf-question" class="block text-sm font-medium text-gray-700 mb-1">Pregunta</label>
                    <input id="qf-question" type="text" maxlength="500"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label for="qf-answer" class="block text-sm font-medium text-gray-700 mb-1">Respuesta</label>
                    <textarea id="qf-answer" rows="6" maxlength="5000"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none"></textarea>
                </div>
                <p id="qf-error" class="hidden text-sm text-red-600"></p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close="question-form"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Cancelar
                    </button>
                    <button id="qf-submit" type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- Delete confirmation modal --}}
    <x-modal name="question-delete" maxWidth="sm">
        <div class="p-6">
            <h3 class="text-base font-semibold text-gray-900 mb-1">Eliminar pregunta</h3>
            <p class="text-sm text-gray-500 mb-6">Esta acción no se puede deshacer.</p>
            <div class="flex justify-end gap-2">
                <button type="button" data-modal-close="question-delete"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancelar
                </button>
                <button id="qd-confirm"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                    Eliminar
                </button>
            </div>
        </div>
    </x-modal>

    <script type="module">
        const $ = window.$;
        const csrfHeaders = {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json',
        };

        // — Create —
        $('[data-create-question]').on('click', function () {
            $('#qf-title').text('Agregar pregunta');
            $('#qf-question').val('');
            $('#qf-answer').val('');
            $('#qf-error').addClass('hidden').text('');
            $('#qf-form').data({ method: 'POST', url: '{{ route('questions.store') }}' });
            $(window).trigger('open-modal', ['question-form']);
        });

        // — Edit —
        $('[data-edit-question]').on('click', function () {
            const payload = JSON.parse($(this).attr('data-payload'));
            $('#qf-title').text('Editar pregunta');
            $('#qf-question').val(payload.question);
            $('#qf-answer').val(payload.answer);
            $('#qf-error').addClass('hidden').text('');
            $('#qf-form').data({ method: 'PATCH', url: $(this).data('url') });
            $(window).trigger('open-modal', ['question-form']);
        });

        // — Submit form (create or edit) —
        $('#qf-form').on('submit', function (e) {
            e.preventDefault();
            const $submit = $('#qf-submit').prop('disabled', true);
            $.ajax({
                url: $(this).data('url'),
                method: $(this).data('method'),
                headers: csrfHeaders,
                contentType: 'application/json',
                data: JSON.stringify({
                    question: $('#qf-question').val(),
                    answer: $('#qf-answer').val(),
                }),
                success: function () { location.reload(); },
                error: function (xhr) {
                    const errors = xhr.responseJSON?.errors;
                    const msg = errors ? Object.values(errors).flat()[0] : 'Error al guardar.';
                    $('#qf-error').text(msg).removeClass('hidden');
                    $submit.prop('disabled', false);
                },
            });
        });

        // — Delete —
        let deleteUrl = null;

        $('[data-delete-question]').on('click', function () {
            deleteUrl = $(this).data('url');
            $(window).trigger('open-modal', ['question-delete']);
        });

        $('#qd-confirm').on('click', function () {
            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: deleteUrl,
                method: 'DELETE',
                headers: csrfHeaders,
                success: function () { location.reload(); },
                error: function () { $btn.prop('disabled', false); },
            });
        });
    </script>
</x-app-layout>
