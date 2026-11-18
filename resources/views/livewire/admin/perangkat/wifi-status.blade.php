@use('App\Enums\StatusWifiPerangkat')

@php
    $status = $this->status;

    // Kelas ditulis lengkap di view agar selalu terdeteksi Tailwind.
    $dotClass = match ($status) {
        StatusWifiPerangkat::Online => 'bg-emerald-500',
        StatusWifiPerangkat::Offline => 'bg-red-500',
        StatusWifiPerangkat::Kosong => 'bg-slate-400',
    };
@endphp

{{-- Satu elemen root. Polling hanya saat tab terlihat. --}}
<div wire:poll.30s.visible class="px-3 pb-3">
    <div
        title="{{ $this->judul }}. {{ $this->keterangan }}"
        class="flex h-12 items-center gap-3 rounded-lg border border-slate-200 bg-slate-50"
        x-bind:class="sidebarExpanded ? 'justify-start px-3' : 'justify-center px-2'"
    >
        {{-- Ikon + titik status --}}
        <span class="relative shrink-0 text-slate-500">
            <x-ui.icon :name="$status->icon()" />

            <span class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full ring-2 ring-slate-50 {{ $dotClass }}"></span>
        </span>

        {{-- Teks: hanya saat sidebar terbuka --}}
        <div x-show="sidebarExpanded" x-cloak class="min-w-0">
            <p class="truncate text-xs font-semibold text-slate-700">
                {{ $this->judul }}
            </p>

            <p class="truncate text-[11px] text-slate-400">
                {{ $this->keterangan }}
            </p>
        </div>

        {{-- Pengganti teks untuk pembaca layar saat sidebar ciut --}}
        <span x-show="!sidebarExpanded" x-cloak class="sr-only">
            {{ $this->judul }}. {{ $this->keterangan }}
        </span>
    </div>
</div>