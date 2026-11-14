@props(['slots' => [], 'selected' => ''])

@use('App\Support\Employees\RegistrationSchema')

@php
    $available = array_keys(array_filter($slots));
    $selectedSlot = $selected === '' ? null : (int) $selected;
@endphp

<div x-data="{ open: false }" class="mt-3">
    <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="fingerprint-slot-list"
        class="flex w-full items-center justify-between rounded-xl bg-slate-50 px-4 py-2.5 text-left text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100">
        <span>
            @if ($available === [])
                Semua slot sudah terpakai
            @else
                {{ count($available) }} dari {{ count($slots) }} slot kosong
                · terkecil: {{ RegistrationSchema::formatSlot($available[0]) }}
            @endif
        </span>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
            class="h-4 w-4 transition-transform" :class="open && 'rotate-180'">
            <path d="m6 9 6 6 6-6" />
        </svg>
    </button>

    <div id="fingerprint-slot-list" x-show="open" x-cloak class="mt-3 rounded-xl border border-slate-100 p-3">
        @if ($available === [])
            <p class="text-xs leading-5 text-slate-500">
                Kapasitas perangkat penuh. Hapus karyawan yang tidak aktif lagi untuk membebaskan slot.
            </p>
        @else
            <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-8 lg:grid-cols-10">
                @foreach ($slots as $slot => $isAvailable)
                    @php($isSelected = $isAvailable && $slot === $selectedSlot)

                    <button type="button" wire:click="selectFingerprintSlot({{ $slot }})"
                        @disabled(! $isAvailable)
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        aria-label="Slot {{ RegistrationSchema::formatSlot($slot) }}, {{ $isAvailable ? 'kosong' : 'terpakai' }}"
                        @class([
                            'rounded-lg py-1.5 text-xs font-semibold tabular-nums transition-colors',
                            'bg-[#EEF3FF] text-blue-700 hover:bg-blue-100' => $isAvailable && ! $isSelected,
                            'bg-blue-600 text-white ring-2 ring-blue-200' => $isSelected,
                            'cursor-not-allowed bg-slate-100 text-slate-300 line-through' => ! $isAvailable,
                        ])>
                        {{ RegistrationSchema::formatSlot($slot) }}
                    </button>
                @endforeach
            </div>

            <div class="mt-3 flex items-center gap-4 text-[11px] text-slate-500">
                <span class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded bg-[#EEF3FF] ring-1 ring-blue-200"></span> Kosong
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded bg-slate-200"></span> Terpakai
                </span>
            </div>
        @endif
    </div>
</div>