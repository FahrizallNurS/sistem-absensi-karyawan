
@php
    $pageName = $paginator->getPageName();
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 bg-slate-50 px-5 py-4">

    {{-- Informasi jumlah data --}}
    <p class="text-xs text-slate-600">
        Menampilkan
        <span class="font-medium">
            {{ $paginator->firstItem() ?? 0 }}
        </span>
        hingga
        <span class="font-medium">
            {{ $paginator->lastItem() ?? 0 }}
        </span>
        dari
        <span class="font-medium">
            {{ $paginator->total() }}
        </span>
        entri
    </p>

    @if ($paginator->hasPages())
        <nav
            aria-label="Navigasi halaman tabel"
            class="flex items-center gap-1"
        >
            {{-- Halaman sebelumnya --}}
            <button
                type="button"
                wire:click="previousPage('{{ $pageName }}')"
                wire:loading.attr="disabled"
                @disabled($paginator->onFirstPage())
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
            >
                Sebelumnya
            </button>

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)

                @if (is_string($element))
                    <span class="px-2 text-xs text-slate-400">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <button
                            type="button"
                            wire:click="setPage({{ $page }}, '{{ $pageName }}')"
                            wire:loading.attr="disabled"
                            @if ($page == $paginator->currentPage())
                                aria-current="page"
                            @endif
                            @class([
                                'min-w-9 rounded-lg px-3 py-2 text-xs font-semibold transition',
                                'bg-blue-700 text-white' => $page == $paginator->currentPage(),
                                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' => $page != $paginator->currentPage(),
                            ])
                        >
                            {{ $page }}
                        </button>
                    @endforeach
                @endif

            @endforeach

            {{-- Halaman selanjutnya --}}
            <button
                type="button"
                wire:click="nextPage('{{ $pageName }}')"
                wire:loading.attr="disabled"
                @disabled($paginator->onLastPage())
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
            >
                Selanjutnya
            </button>
        </nav>
    @endif
</div>