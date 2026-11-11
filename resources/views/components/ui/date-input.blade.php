@props(['label' => null])

{{-- Default type="date"; ganti dengan type="month" bila perlu. --}}
<label class="flex items-center gap-2">
    @if ($label)
        <span class="text-xs text-slate-500">{{ $label }}</span>
    @endif

    <input
        {{ $attributes->merge(['type' => 'date'])->class([
            'h-10 rounded-xl border border-slate-200 bg-white
             px-3 text-sm text-slate-700 outline-none transition
             focus:border-blue-500 focus:ring-2 focus:ring-blue-100',
        ]) }}
    />
</label>