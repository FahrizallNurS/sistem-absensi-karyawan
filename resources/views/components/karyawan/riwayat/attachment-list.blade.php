@props([
    'attachments' => [],
])

{{--
    Daftar lampiran pengajuan. Setiap lampiran yang tersedia dibuka di modal
    (x-ui.attachment-viewer), tidak lagi di tab baru.

    Bentuk tiap item (dari Riwayat\Pengajuan::presentAttachments()):
    label, name, url, kind (image|pdf|other), available.
--}}
@if (count($attachments) > 0)
    <div x-data class="mt-3 space-y-2">
        @foreach ($attachments as $file)
            @if ($file['available'])
                {{-- href tetap ada sebagai cadangan; klik biasa membuka modal. --}}
                <a
                    href="{{ $file['url'] }}"
                    x-on:click.prevent="$dispatch('open-attachment', @js($file))"
                    class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                >
                    @if ($file['kind'] === 'image')
                        <img
                            src="{{ $file['url'] }}"
                            alt=""
                            loading="lazy"
                            decoding="async"
                            class="h-11 w-11 shrink-0 rounded-lg border border-slate-200 bg-white object-cover"
                        >
                    @else
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <x-ui.icon name="file-text" class="h-5 w-5" />
                        </span>
                    @endif

                    <span class="min-w-0 flex-1">
                        <span class="block text-xs text-slate-500">{{ $file['label'] }}</span>
                        <span class="block truncate text-sm font-medium text-slate-800">{{ $file['name'] }}</span>
                    </span>

                    <span class="sr-only">Lihat lampiran</span>
                    <x-ui.icon name="eye" class="h-4 w-4 text-slate-400" />
                </a>
            @else
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                        <x-ui.icon name="file-text" class="h-5 w-5" />
                    </span>

                    <span class="min-w-0 flex-1">
                        <span class="block text-xs text-slate-500">{{ $file['label'] }}</span>
                        <span class="block truncate text-sm font-medium text-slate-500">{{ $file['name'] }}</span>
                        <span class="block text-xs text-red-600">File tidak tersedia</span>
                    </span>
                </div>
            @endif
        @endforeach

        <x-ui.attachment-viewer />
    </div>
@endif