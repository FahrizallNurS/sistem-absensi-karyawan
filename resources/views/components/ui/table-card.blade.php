@props([
    'title',
    'description' => null,
    'records' => null,
])

<section
    aria-labelledby="table-card-title"
    {{ $attributes->class([
        'rounded-2xl border border-slate-200
         bg-white p-5 shadow-sm lg:p-6',
    ]) }}
>
    {{-- Header Card --}}
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2
                id="table-card-title"
                class="text-lg font-bold text-slate-900"
            >
                {{ $title }}
            </h2>

            @if ($description)
                <p class="mt-1 text-sm text-slate-600">
                    {{ $description }}
                </p>
            @endif
        </div>

        {{ $badge ?? '' }}
    </div>

    {{-- Filter dan tabel --}}
    {{ $slot }}

    {{-- Pagination --}}
    @if ($records)
        <div class="mt-5 border-t border-slate-200 pt-4">
            {{ $records->links('components.ui.pagination') }}
        </div>
    @endif
</section>