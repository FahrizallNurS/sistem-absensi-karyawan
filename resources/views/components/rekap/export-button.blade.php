@props(['report', 'period', 'search' => ''])

@php
    $url = route('admin.rekap.export', array_filter([
        'report' => $report->value,
        $report->periodParam() => $period,
        'q' => trim($search),
    ], fn (string $value): bool => $value !== ''));
@endphp

<x-ui.button variant="outline" :href="$url">
    <x-ui.icon name="download" class="h-4 w-4" />
    Export PDF
</x-ui.button>