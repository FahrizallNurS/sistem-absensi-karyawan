@props([
    'closeAction' => null,
    'maxWidth' => 'md',
    'openOnMount' => true,
    'closeOnBackdrop' => true,
])

@php
    $widths = [
        'md' => 'max-w-md',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-3xl',
    ];
@endphp

<dialog
    wire:ignore.self

    @if ($openOnMount)
        x-data
        x-init="$el.showModal()"
    @endif

    @if ($closeAction !== null)
        x-on:cancel.prevent="$wire.{{ $closeAction }}()"

        @if ($closeOnBackdrop)
            x-on:click.self="$wire.{{ $closeAction }}()"
        @endif
    @elseif ($closeOnBackdrop)
        x-on:click.self="$el.close()"
    @endif

    {{ $attributes->class([
        'm-auto max-h-[90vh] w-[calc(100%-2rem)]
         overflow-y-auto rounded-2xl border-0
         bg-white p-0 shadow-2xl
         backdrop:bg-slate-900/60',

        $widths[$maxWidth] ?? $widths['md'],
    ]) }}
>
    {{ $slot }}
</dialog>
