@props([
    'label' => 'Cari',
    'placeholder' => 'Cari...',
])

<div class="relative w-full lg:max-w-xs">
    <x-ui.icon
        name="search"
        class="pointer-events-none absolute left-3.5 top-1/2
               h-5 w-5 -translate-y-1/2 text-slate-400"
    />

    <input
        type="search"
        aria-label="{{ $label }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->class([
            'h-10 w-full rounded-xl border border-slate-200
             bg-white py-2 pl-10 pr-4 text-sm text-slate-700
             outline-none transition placeholder:text-slate-400
             focus:border-blue-500 focus:ring-2 focus:ring-blue-100
             disabled:cursor-not-allowed',
        ]) }}
    />
</div>