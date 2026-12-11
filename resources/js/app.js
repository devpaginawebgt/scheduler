import $ from 'jquery';
window.$ = window.jQuery = $;

import 'flowbite';

// Dropdown
$(document).on('click', '[data-dropdown-trigger]', function (e) {
    e.stopPropagation();
    const $menu = $(this).siblings('[data-dropdown-menu]');
    $('[data-dropdown-menu]').not($menu).addClass('hidden');
    $menu.toggleClass('hidden');
});

$(document).on('click', function () {
    $('[data-dropdown-menu]').addClass('hidden');
});

// Mobile nav
$(document).on('click', '#mobile-menu-btn', function () {
    $('#mobile-menu').toggleClass('hidden');
    $('#mobile-icon-open, #mobile-icon-close').toggleClass('hidden');
});

// Auto-hide elements (profile save notices)
$('[data-auto-hide]').each(function () {
    const $el = $(this);
    setTimeout(function () { $el.fadeOut(300); }, 2000);
});

// Lead drawer
const sourceLabels = {
    meta_ad:          'Anuncio de Meta',
    landing_demo:     'Landing — Agendar demo',
    landing_question: 'Landing — Pregunta',
    landing_price:    'Landing — Precio',
};

const stageColors = window.stageColors || {};

function buildDrawerRow(label, value) {
    if (value === null || value === undefined || value === '') return null;
    return $('<div>').addClass('flex flex-col gap-0.5 min-w-0').append(
        $('<span>').addClass('text-xs text-gray-400').text(label),
        $('<span>').addClass('text-sm text-gray-800 break-all').text(value)
    );
}

function buildSection(title) {
    return $('<div>').addClass('pt-4 border-t border-gray-100 flex flex-col gap-3').append(
        $('<p>').addClass('text-xs font-semibold text-gray-700 uppercase tracking-wide').text(title)
    );
}

function renderAppointment($body, appt) {
    const isPending   = appt.scheduled_at_iso && new Date(appt.scheduled_at_iso) > new Date();
    const statusClass = appt.confirmed ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700';
    const statusText  = appt.confirmed ? 'Confirmada' : 'Sin confirmar';

    const $header = $('<div>').addClass('flex items-center gap-2').append(
        $('<p>').addClass('text-xs font-semibold text-gray-700 uppercase tracking-wide').text('Reunión agendada')
    );
    if (isPending) {
        $header.append($('<span>').addClass(`text-xs font-medium px-2 py-0.5 rounded-full ${statusClass}`).text(statusText));
    }

    const $section = $('<div>').addClass('pt-4 border-t border-gray-100 flex flex-col gap-3').append($header);

    const $apptGrid = $('<div>').addClass('grid grid-cols-2 gap-x-4 gap-y-3');
    const apptRows = [
        { label: 'Fecha',  value: appt.scheduled_at },
        { label: 'Notas',  value: appt.notes },
    ];
    apptRows.forEach(({ label, value }) => {
        const $row = buildDrawerRow(label, value);
        if ($row) $apptGrid.append($row);
    });
    $section.append($apptGrid);

    if (appt.meet_url) {
        $section.append(
            $('<div>').addClass('flex flex-col gap-0.5').append(
                $('<span>').addClass('text-xs text-gray-400').text('Enlace Meet'),
                $('<a>').addClass('text-sm text-blue-600 hover:underline truncate')
                    .attr({ href: appt.meet_url, target: '_blank' })
                    .text(appt.meet_url)
            )
        );
    }

    $body.append($section);
}

function renderMessages($body, messages) {
    if (!messages || messages.length === 0) return;

    const $section = buildSection('Historial de mensajes');
    const $feed = $('<div>').addClass('flex flex-col gap-2 max-h-108 overflow-y-auto pr-1');

    messages.forEach(msg => {
        const isUser = msg.role === 'user';
        $feed.append(
            $('<div>').addClass(`flex flex-col gap-0.5 ${isUser ? 'items-start' : 'items-end'}`).append(
                $('<span>').addClass(`text-sm px-3 py-2 rounded-2xl max-w-[85%] whitespace-pre-wrap break-words ${isUser ? 'bg-gray-100 text-gray-800' : 'bg-blue-500 text-white'}`).text(msg.text),
                $('<span>').addClass('text-[10px] text-gray-400 px-1').text(msg.created_at)
            )
        );
    });

    $section.append($feed);
    $body.append($section);
}

function openDrawer(lead) {
    $('#drawer-name').text(lead.display_name);

    const color = stageColors[lead.stage] || 'bg-gray-100 text-gray-500';
    $('#drawer-stage').removeClass().addClass(`mt-1.5 inline-block text-xs font-medium px-2 py-0.5 rounded-full ${color}`).text(lead.stage);

    const $body = $('#drawer-body').empty();

    $body.append(
        $('<p>').addClass('text-xs font-semibold text-gray-700 uppercase tracking-wide mb-3').text('Datos')
    );

    const rows = [
        { label: 'Empresa',    value: lead.company },
        { label: 'Teléfono',   value: lead.phone },
        { label: 'Correo',     value: lead.email },
        { label: 'Negocio',    value: lead.business },
        { label: 'Origen',     value: lead.source ? (sourceLabels[lead.source] ?? lead.source) : null },
        { label: 'Mensajes',   value: lead.messages },
        { label: 'Registrado', value: lead.created_at },
    ];
    const $grid = $('<div>').addClass('grid grid-cols-2 gap-x-4 gap-y-3');
    rows.forEach(({ label, value }) => {
        const $row = buildDrawerRow(label, value);
        if ($row) $grid.append($row);
    });
    $body.append($grid);

    // Spinner while loading appointment + messages
    const $spinner = $('<div>').addClass('pt-4 border-t border-gray-100 flex justify-center').append(
        $('<div>').addClass('w-5 h-5 border-2 border-gray-200 border-t-blue-500 rounded-full animate-spin')
    );
    $body.append($spinner);

    $.getJSON(`/dashboard/leads/${lead.id}`, function (data) {
        $spinner.remove();
        if (data.appointment) renderAppointment($body, data.appointment);
        renderMessages($body, data.messages);
    });

    $('#drawer-backdrop').removeClass('hidden');
    $('#lead-drawer').removeClass('translate-x-full').addClass('translate-x-0');
}

function closeDrawer() {
    $('#lead-drawer').removeClass('translate-x-0').addClass('translate-x-full');
    $('#drawer-backdrop').addClass('hidden');
}

$(document).on('click', '[data-lead-card]', function () {
    openDrawer($(this).data('lead'));
});

$(document).on('click', '[data-open-drawer]', function (e) {
    e.stopPropagation();
    openDrawer($(this).data('lead'));
});

function patchAndMoveCard($btn, $card, url, targetStage, onSuccess) {
    $btn.prop('disabled', true).addClass('opacity-60 cursor-not-allowed');
    const $fromCol = $card.closest('[data-stage]');
    $.ajax({
        url: url,
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function (data) {
            const $toCol = $(`[data-stage="${targetStage}"]`);
            $fromCol.find('[data-stage-count]').text(function (_, v) { return parseInt(v) - 1; });
            $toCol.find('[data-stage-count]').text(function (_, v) { return parseInt(v) + 1; });
            $card.fadeOut(200, function () {
                $(this).remove();
                const $newCard = $(data.html).hide();
                $toCol.find('[data-stage-cards]').prepend($newCard);
                $newCard.fadeIn(200);
            });
            if (typeof onSuccess === 'function') onSuccess();
        },
        error: function () {
            $btn.prop('disabled', false).removeClass('opacity-60 cursor-not-allowed');
        },
    });
}

function patchAndReplaceCard($btn, $card, url, onSuccess) {
    $btn.prop('disabled', true).addClass('opacity-60 cursor-not-allowed');
    $.ajax({
        url: url,
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function (data) {
            const $newCard = $(data.html).hide();
            $card.after($newCard);
            $card.remove();
            $newCard.fadeIn(200);
            if (typeof onSuccess === 'function') onSuccess();
        },
        error: function () {
            $btn.prop('disabled', false).removeClass('opacity-60 cursor-not-allowed');
        },
    });
}

let toastTimer = null;
function showToast(message, durationMs = 4000) {
    const $toast = $('#app-toast');
    clearTimeout(toastTimer);
    $toast.text(message).removeClass('hidden');
    toastTimer = setTimeout(() => $toast.addClass('hidden'), durationMs);
}

let pendingArchive = null;
let pendingNoShow = null;

$(document).on('click', '#archive-confirm-btn', function () {
    if (! pendingArchive) return;
    const { $btn, $card, url } = pendingArchive;
    pendingArchive = null;
    $(window).trigger('close-modal', ['archive-confirm']);
    const $col = $card.closest('[data-stage]');
    $btn.prop('disabled', true);
    $.ajax({
        url,
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function () {
            $col.find('[data-stage-count]').text(function (_, v) { return parseInt(v) - 1; });
            $card.fadeOut(200, function () { $(this).remove(); });
            showToast('Prospecto archivado correctamente.');
        },
        error: function () { $btn.prop('disabled', false); },
    });
});

$(document).on('click', '#no-show-confirm-btn', function () {
    if (! pendingNoShow) return;
    const { $btn, $card, url } = pendingNoShow;
    pendingNoShow = null;
    $(window).trigger('close-modal', ['no-show-confirm']);
    patchAndReplaceCard($btn, $card, url, () => {
        showToast('Recordatorio enviado. El prospecto sabe que se perdió la reunión.');
    });
});

$(document).on('click', '[data-action-btn]', function (e) {
    e.stopPropagation();
    const $btn   = $(this);
    const $card  = $btn.closest('[data-lead-card]');
    const lead   = $card.data('lead');
    const action = $btn.data('action');

    if (action === 'archive') {
        pendingArchive = { $btn, $card, url: `/dashboard/leads/${lead.id}/archive` };
        $('#archive-lead-name').text(lead.display_name || lead.name);
        $(window).trigger('open-modal', ['archive-confirm']);
    } else if (action === 'attend') {
        patchAndMoveCard($btn, $card, `/dashboard/leads/${lead.id}/attend`, 'Cotizacion', () => {
            showToast('Reunión marcada como atendida. El prospecto pasó a Cotización.');
        });
    } else if (action === 'quote-sent') {
        patchAndReplaceCard($btn, $card, `/dashboard/leads/${lead.id}/quote-sent`, () => {
            showToast('Cotización marcada como enviada.');
        });
    } else if (action === 'client') {
        patchAndMoveCard($btn, $card, `/dashboard/leads/${lead.id}/client`, 'Cliente', () => {
            showToast('¡Nuevo cliente! El prospecto fue movido a Cliente.');
        });
    } else if (action === 'no-client') {
        if (lead.stage === 'Cotizacion' && !lead.quote_no_reply_at) {
            patchAndReplaceCard($btn, $card, `/dashboard/leads/${lead.id}/quote-no-reply`, () => {
                showToast('Seguimiento registrado. El prospecto sabe que estás pendiente de su respuesta.');
            });
        } else {
            pendingArchive = { $btn, $card, url: `/dashboard/leads/${lead.id}/archive` };
            $('#archive-lead-name').text(lead.display_name || lead.name);
            $(window).trigger('open-modal', ['archive-confirm']);
        }
    } else if (action === 'no-show') {
        pendingNoShow = { $btn, $card, url: `/dashboard/leads/${lead.id}/no-show` };
        $('#no-show-lead-name').text(lead.display_name || lead.name);
        $(window).trigger('open-modal', ['no-show-confirm']);
    }
});

$('#drawer-close, #drawer-backdrop').on('click', closeDrawer);

$(document).on('keydown', function (e) {
    if (e.key === 'Escape') closeDrawer();
});

// Modal — opened/closed via $(window).trigger('open-modal', [name])
$(window).on('open-modal', function (e, name) {
    $('#modal-' + name).removeClass('hidden');
    $('body').addClass('overflow-y-hidden');
});

$(window).on('close-modal', function (e, name) {
    $('#modal-' + name).addClass('hidden');
    $('body').removeClass('overflow-y-hidden');
});

$(document).on('click', '[data-modal-close]', function () {
    const name = $(this).data('modal-close');
    $(window).trigger('close-modal', [name]);
});

$(document).on('click', '[data-modal-backdrop]', function () {
    const name = $(this).data('modal-backdrop');
    $(window).trigger('close-modal', [name]);
});

$(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
        $('[id^="modal-"]').addClass('hidden');
        $('body').removeClass('overflow-y-hidden');
    }
});
