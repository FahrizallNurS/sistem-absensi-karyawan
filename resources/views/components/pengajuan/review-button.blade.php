@props(['submission'])

@php
    $routes = [
        'cuti' => 'admin.pengajuan.cuti.show',
        'izin' => 'admin.pengajuan.izin.show',
        'lembur' => 'admin.pengajuan.lembur.show',
        'reimbursement' => 'admin.pengajuan.reimbursement.show',
    ];

    $route = $routes[$submission['type']] ?? null;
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
