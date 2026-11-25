<dialog
    wire:ignore
    x-data="{
        file: null,
        status: 'loading',
        open(file) {
            this.file = file;
            this.status = file.kind === 'other' ? 'ready' : 'loading';

            if (! this.$el.open) this.$el.showModal();
        },
    }"
    x-id="['attachment-title']"
    x-on:open-attachment.window="open($event.detail)"
    x-on:close="file = null"
    x-on:click.self="$el.close()"
    x-bind:aria-labelledby="$id('attachment-title')"
    {{ $attributes->class([
        'm-auto flex-col overflow-hidden border-0 bg-white p-0 shadow-2xl',
        'h-dvh max-h-none w-full max-w-none rounded-none backdrop:bg-slate-900/70',
        'open:flex sm:h-[min(88dvh,52rem)] sm:w-[min(94vw,56rem)] sm:rounded-2xl',
    ]) }}
>
    {{-- Header --}}
    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-4 py-3 sm:px-6 sm:py-4">
        <div class="min-w-0">
            <h2
                x-bind:id="$id('attachment-title')"
                x-text="file?.label"
                class="truncate text-base font-bold text-slate-900 sm:text-lg"
            ></h2>

            <p x-text="file?.name" class="mt-0.5 truncate text-xs text-slate-500"></p>
        </div>

        <button
            type="button"
            autofocus
            x-on:click="$root.close()"
            aria-label="Tutup pratinjau"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition-colors hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
            <x-ui.icon name="x" class="h-4 w-4" />
        </button>
    </header>

    {{-- Isi pratinjau --}}
    <div
        x-bind:aria-busy="status === 'loading'"
        class="relative flex min-h-0 flex-1 items-center justify-center overflow-auto bg-slate-100 p-3 sm:p-4"
    >
        {{-- Memuat --}}
        <div
            x-show="file && status === 'loading'"
            x-cloak
            class="absolute inset-0 z-10 flex items-center justify-center bg-slate-100"
        >
            <span
                role="status"
                class="h-8 w-8 animate-spin rounded-full border-4 border-slate-300 border-t-blue-600 motion-reduce:animate-none"
            >
                <span class="sr-only">Memuat lampiran…</span>
            </span>
        </div>

        {{-- Gambar --}}
        <template x-if="file?.kind === 'image'">
            <img
                x-bind:src="file.url"
                x-bind:alt="'Pratinjau ' + file.name"
                x-show="status !== 'error'"
                x-on:load="status = 'ready'"
                x-on:error="status = 'error'"
                decoding="async"
                class="max-h-full w-auto max-w-full rounded-lg border border-slate-200 bg-white object-contain"
            >
        </template>

        {{-- PDF --}}
        <template x-if="file?.kind === 'pdf'">
            <iframe
                x-bind:src="file.url"
                x-bind:title="'Pratinjau ' + file.name"
                x-on:load="status = 'ready'"
                class="h-full w-full rounded-lg border border-slate-200 bg-white"
            ></iframe>
        </template>

        {{-- Tidak bisa ditampilkan --}}
        <div
            x-show="file && (file.kind === 'other' || status === 'error')"
            x-cloak
            class="max-w-xs text-center"
        >
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400">
                <x-ui.icon name="file-text" class="h-5 w-5" />
            </span>

            <p
                x-text="status === 'error' ? 'Gambar gagal dimuat' : 'Pratinjau tidak tersedia'"
                class="mt-3 text-sm font-semibold text-slate-700"
            ></p>

            <p class="mt-1 text-xs text-slate-500">
                Kamu masih bisa mengunduh file ini atau membukanya di tab baru.
            </p>
        </div>
    </div>

    {{-- Footer --}}
    <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4">
        {{-- Cadangan bila PDF tidak tampil di peramban tertentu (mis. sebagian HP). --}}
        <a
            x-bind:href="file?.url"
            target="_blank"
            rel="noopener noreferrer"
            class="text-xs font-medium text-blue-600 hover:underline"
        >
            Buka di tab baru
        </a>

        <div class="flex items-center gap-2">
            <a
                x-bind:href="file?.url"
                x-bind:download="file?.name"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                <x-ui.icon name="download" class="h-4 w-4" />
                Unduh
            </a>

            <x-ui.button size="sm" x-on:click="$root.close()">
                Tutup
            </x-ui.button>
        </div>
    </footer>
</dialog>