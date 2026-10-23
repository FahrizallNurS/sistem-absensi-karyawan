@props([
    'items' => [],
])

<nav
    aria-label="Breadcrumb"
    {{ $attributes->class(['text-sm text-slate-500']) }}
>
    <ol class="flex flex-wrap items-center gap-2">

        @foreach ($items as $item)

            @if (! $loop->first)
                <li aria-hidden="true" class="text-slate-300">
                    /
                </li>
            @endif

            <li>
                @if (! $loop->last && ! empty($item['url']))

                    <a
                        href="{{ $item['url'] }}"
                        class="transition-colors hover:text-blue-600"
                    >
                        {{ $item['label'] }}
                    </a>

                @else

                    <span
                        @if ($loop->last)
                            aria-current="page"
                        @endif
                        @class([
                            'font-medium text-slate-700' => $loop->last,
                        ])
                    >
                        {{ $item['label'] }}
                    </span>

                @endif
            </li>

        @endforeach

    </ol>
</nav>
