@props([
    'id',
    'label',
    'options',
    'placeholder' => null,
])

{{-- Atribut tambahan (mis. wire:model) diteruskan ke <select>. --}}
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-xs font-medium text-slate-500">
        {{ $label }}
    </label>

    <div class="relative">
        <select
            id="{{ $id }}"
            {{ $attributes->class([
                'h-11 w-full cursor-pointer appearance-none rounded-xl',
                'border border-slate-200 bg-white pl-3 pr-9 text-sm text-slate-700',
                'outline-none transition',
                'focus:border-blue-500 focus:ring-2 focus:ring-blue-100',
            ]) }}
        >
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $value => $text)
                <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
        </select>

        <x-ui.icon
            name="chevron-down"
            class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
        />
    </div>
</div>
