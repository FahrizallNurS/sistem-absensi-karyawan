@props([
    'id',
    'label',
])

{{-- Input bulan seperti filter "Periode" di panel admin. Atribut tambahan (mis. wire:model) diteruskan ke <input>. --}}
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-xs font-medium text-slate-500">
        {{ $label }}
    </label>

    <input
        id="{{ $id }}"
        {{ $attributes->merge(['type' => 'month'])->class([
            'h-11 w-full rounded-xl border border-slate-200 bg-white px-3',
            'text-sm text-slate-700 outline-none transition',
            'focus:border-blue-500 focus:ring-2 focus:ring-blue-100',
        ]) }}
    />
</div>