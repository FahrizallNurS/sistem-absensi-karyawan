@php
    $pageName = $paginator->getPageName();

    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();

    // Maksimal 3 tombol angka
    $maxVisible = 3;

    $startPage = max(
        1,
        min(
            $currentPage - 1,
            $lastPage - $maxVisible + 1
        )
    );

    $endPage = min(
        $lastPage,
        $startPage + $maxVisible - 1
    );
@endphp

<div class="flex flex-wrap items-center justify-between gap-4
            border-t border-slate-200 bg-slate-50 px-5 py-4">

    {{-- Informasi jumlah data --}}
    <p class="text-xs text-slate-600">
        Menampilkan
        {{ $paginator->firstItem() ?? 0 }}
        hingga
        {{ $paginator->lastItem() ?? 0 }}
        dari
        {{ $paginator->total() }}
        entri
    </p>

    @if ($paginator->hasPages())
        <nav
            aria-label="Navigasi halaman tabel"
            class="flex items-center gap-1"
        >

            {{-- Sebelumnya --}}
            <button
                type="button"
                wire:click="previousPage('{{ $pageName }}')"
                wire:loading.attr="disabled"
                @disabled($paginator->onFirstPage())
                class="rounded-lg border border-slate-200
                       bg-white px-3 py-2 text-xs text-slate-700
                       hover:bg-slate-100
                       disabled:cursor-not-allowed
                       disabled:opacity-40"
            >
                Sebelumnya
            </button>

            {{-- Maksimal 3 nomor halaman --}}
            @for ($page = $startPage; $page <= $endPage; $page++)
                <button
                    type="button"
                    wire:key="pagination-{{ $pageName }}-{{ $page }}"
                    wire:click="setPage({{ $page }}, '{{ $pageName }}')"
                    wire:loading.attr="disabled"

                    @if ($page === $currentPage)
                        aria-current="page"
                    @endif

                    @class([
                        'min-w-9 rounded-lg px-3 py-2 text-xs font-semibold transition',
                        'bg-blue-700 text-white' => $page === $currentPage,
                        'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' => $page !== $currentPage,
                    ])
                >
                    {{ $page }}
                </button>
            @endfor

            {{-- Selanjutnya --}}
            <button
                type="button"
                wire:click="nextPage('{{ $pageName }}')"
                wire:loading.attr="disabled"
                @disabled($paginator->onLastPage())
                class="rounded-lg border border-slate-200
                       bg-white px-3 py-2 text-xs text-slate-700
                       hover:bg-slate-100
                       disabled:cursor-not-allowed
                       disabled:opacity-40"
            >
                Selanjutnya
            </button>

        </nav>
    @endif
</div>
