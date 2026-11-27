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

const stageColors = {
    'Nueva':       'bg-sky-100 text-sky-700',
    'Seguimiento': 'bg-amber-100 text-amber-700',
    'Demo':        'bg-violet-100 text-violet-700',
    'Cliente':     'bg-emerald-100 text-emerald-700',
    'Descartado':  'bg-gray-100 text-gray-500',
};

function buildDrawerRow(label, value) {
    if (value === null || value === undefined || value === '') return null;
    return $('<div>').addClass('flex flex-col gap-0.5').append(
        $('<span>').addClass('text-xs text-gray-400').text(label),
        $('<span>').addClass('text-sm text-gray-800').text(value)
    );
}

function openDrawer(lead) {
    $('#drawer-name').text(lead.display_name);

    const color = stageColors[lead.stage] || 'bg-gray-100 text-gray-500';
    $('#drawer-stage').removeClass().addClass(`mt-1.5 inline-block text-xs font-medium px-2 py-0.5 rounded-full ${color}`).text(lead.stage);

    const $body = $('#drawer-body').empty();

    const rows = [
        // { label: 'WhatsApp',   value: lead.name && lead.name !== lead.whatsapp_name ? lead.whatsapp_name : null },
        { label: 'Teléfono',   value: lead.phone },
        { label: 'Correo',     value: lead.email },
        { label: 'Empresa',    value: lead.company },
        { label: 'Negocio',    value: lead.business },
        { label: 'Origen',     value: lead.source ? (sourceLabels[lead.source] ?? lead.source) : null },
        { label: 'Mensajes',   value: lead.messages },
        { label: 'Registrado', value: lead.created_at },
    ];

    rows.forEach(({ label, value }) => {
        const $row = buildDrawerRow(label, value);
        if ($row) $body.append($row);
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

$(document).on('click', '[data-action-btn]', function (e) {
    e.stopPropagation();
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
