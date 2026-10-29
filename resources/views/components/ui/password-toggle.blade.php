@props([
    'visible',
    'toggle',
])

<button
    type="button"
    x-on:click="{{ $toggle }}"
    x-bind:aria-label="({{ $visible }}) ? 'Sembunyikan password' : 'Tampilkan password'"
    x-bind:aria-pressed="({{ $visible }}).toString()"
    {{ $attributes->class(['absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-500 hover:bg-blue-100']) }}
>
    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.8"
        stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z" />
        <circle cx="12" cy="12" r="3" />
        <path x-show="!({{ $visible }})" d="M3 3l18 18" />
    </svg>
</button>