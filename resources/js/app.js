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
