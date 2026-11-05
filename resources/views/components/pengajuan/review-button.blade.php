@props(['submission'])

@php
    $type = \App\Enums\JenisPengajuan::fromKey($submission['type']);
    $route = $type?->routeName();
@endphp

<x-ui.button
    variant="soft"
    size="sm"
    :href="$route
        ? route($route, ['submission' => $submission['id']])
        : null"
    :disabled="$route === null"
    :title="$route === null
        ? 'Halaman tinjau belum tersedia'
        : null"
>
    Tinjau
</x-ui.button>
