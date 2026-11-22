@props([
    'label',
    'field' => null,
    'value' => '',
    'editing' => false,
    'type' => 'text',
    'maxLength' => 25,
    'compact' => false,
])

<div {{ $attributes->class([
    'grid gap-2 border-b border-slate-100 last:border-b-0 md:grid-cols-[240px_minmax(0,1fr)] md:gap-6',
    'py-2' => $compact,
    'py-4' => ! $compact,
]) }}>
    <label
        @if ($field && $editing) for="profile-{{ $field }}" @endif
        @class([
            'text-sm font-medium text-slate-500',
            'pt-1' => $compact,
            'pt-2' => ! $compact,
        ])
    >
        {{ $label }}
    </label>

    <div class="min-w-0">
        @if ($editing && $field)
            @if ($type === 'gender')
                <select
                    id="profile-{{ $field }}"
                    wire:model="form.{{ $field }}"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            @elseif ($type === 'textarea')
                <textarea
                    id="profile-{{ $field }}"
                    wire:model="form.{{ $field }}"
                    rows="3"
                    maxlength="500"
                    class="w-full resize-y rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                ></textarea>
            @else
                <input
                    id="profile-{{ $field }}"
                    type="{{ $type }}"
                    wire:model="form.{{ $field }}"
                    maxlength="{{ $maxLength }}"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
            @endif

            @error('form.'.$field)
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        @else
            <p @class([
                'break-words text-sm font-semibold text-slate-900',
                'py-1' => $compact,
                'py-2' => ! $compact,
            ])>{{ $value }}</p>
        @endif
    </div>
</div>
