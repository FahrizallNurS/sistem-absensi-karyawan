@php
    $user = auth()->user();

    $namaPemohon = $user?->nama ?? 'Rafid Dwi Putra Andino';

    $kodeKaryawan = $user?->karyawan?->kode_karyawan
        ?? $user?->karyawan?->nip
        ?? 'KRY-' . str_pad((string) ($user?->karyawan?->id ?? $user?->id ?? 1), 4, '0', STR_PAD_LEFT);

    $sisaCuti = $user?->karyawan?->sisa_cuti ?? 12;

    $initials = collect(explode(' ', trim($namaPemohon)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div
    x-data
    x-effect="document.body.classList.toggle('overflow-hidden', $wire.open)"
>
    @if ($open)
        <div
            @keydown.escape.window="$wire.closeModal()"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cuti-modal-title"
        >
            {{-- Backdrop Gelap dengan Efek Blur --}}
            <div
                wire:click="closeModal"
                class="fixed inset-0 bg-slate-900/40 backdrop-blur-[3px] transition-opacity"
            ></div>

            {{-- Kontainer Card (Bottom Sheet di HP/iPhone, Popup Modal di Desktop/Tablet) --}}
            <div class="relative z-10 w-full sm:max-w-[500px] max-h-[92dvh] sm:max-h-[90dvh] flex flex-col bg-white rounded-t-[28px] sm:rounded-[24px] shadow-2xl shadow-slate-900/15 border border-slate-100 overflow-hidden pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)]">

                {{-- Garis Handle Geser (Khusus HP) --}}
                <div class="w-10 h-1 rounded-full bg-slate-200 mx-auto mt-3 mb-1 sm:hidden shrink-0"></div>

                @if ($step === 'form')
                    @include('livewire.karyawan.pengajuan.cuti.partials.step-form')
                @elseif ($step === 'confirm')
                    @include('livewire.karyawan.pengajuan.cuti.partials.step-confirm')
                @else
                    @include('livewire.karyawan.pengajuan.cuti.partials.step-success')
                @endif

            </div>
        </div>
    @endif
</div>