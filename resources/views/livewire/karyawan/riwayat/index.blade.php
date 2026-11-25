<div class="space-y-6 sm:space-y-8">

    {{-- Header Halaman & Tanggal --}}
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-blue-600">
                Catatan Karyawan
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Riwayat &amp; Rekap
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                Lihat dan pantau catatan presensi serta pengajuanmu.
            </p>
        </div>

        <div class="inline-flex w-fit items-center gap-2.5 rounded-xl border border-slate-200/90 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-2xs sm:px-4 sm:py-2.5 sm:text-sm">
            <x-ui.icon name="calendar" class="h-4 w-4 text-blue-600" />
            <span>{{ $formattedDate }}</span>
        </div>
    </header>

    {{-- Tab. Berpindah tab = pindah halaman, sehingga filter tiap tab mulai bersih. --}}
    <nav
        role="tablist"
        aria-label="Pilih jenis riwayat"
        class="grid w-full grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 sm:inline-grid sm:w-auto"
    >
        @foreach ($tabs as $key => $label)
            <a
                href="{{ route('karyawan.riwayat.index', $key === 'presensi' ? [] : ['tab' => $key]) }}"
                wire:navigate
                role="tab"
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class([
                    'whitespace-nowrap rounded-lg px-4 py-2 text-center text-sm font-semibold transition-colors sm:px-6',
                    'bg-white text-blue-600 shadow-2xs' => $tab === $key,
                    'text-slate-500 hover:text-slate-800' => $tab !== $key,
                ])
            >
                {{ $label }}
            </a>
        @endforeach
    </nav>

    {{-- Isi tab --}}
    @if ($tab === 'pengajuan')
        <livewire:karyawan.riwayat.pengajuan />
    @else
        <livewire:karyawan.riwayat.presensi />
    @endif

</div>