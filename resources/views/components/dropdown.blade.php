@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-white'])

@php
$alignmentClasses = match ($align) {
    'left'  => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top'   => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48'    => 'w-48',
    default => $width,
};
@endphp

<div class="relative">
    <div data-dropdown-trigger>
        {{ $trigger }}
    </div>

    <div data-dropdown-menu
         class="hidden absolute z-50 mt-2 {{ $width }} rounded-md shadow-lg {{ $alignmentClasses }}">
        <div class="rounded-md ring-1 ring-black ring-opacity-5 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
