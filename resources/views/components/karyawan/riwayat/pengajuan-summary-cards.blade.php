@props([
    'summary',
    'periodLabel',
])

@php
    // Kunci mengikuti GetEmployeeSubmissionHistoryAction::summarize().
    $cards = [
        'izin' => ['label' => 'Izin', 'card' => 'bg-[#eef4ff]', 'value' => 'text-[#2563eb]'],
        'cuti' => ['label' => 'Cuti', 'card' => 'bg-[#f5f0ff]', 'value' => 'text-[#7c3aed]'],
        'lembur' => ['label' => 'Lembur', 'card' => 'bg-[#fff7e6]', 'value' => 'text-[#d97706]'],
        'reimbursement' => ['label' => 'Reimbursement', 'card' => 'bg-[#eafaf3]', 'value' => 'text-[#0d8a5c]'],
    ];
@endphp

<section aria-labelledby="ringkasan-pengajuan-title" class="space-y-3 sm:space-y-4">
    <div class="flex items-center justify-between gap-2">
        <h2 id="ringkasan-pengajuan-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
            Ringkasan pengajuan
        </h2>

        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 sm:text-sm">
            <x-ui.icon name="calendar" class="h-3.5 w-3.5 text-slate-400 sm:h-4 sm:w-4" />
            <span>{{ $periodLabel }}</span>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($cards as $key => $card)
            <div class="flex flex-col items-center justify-center rounded-2xl px-3 py-4 text-center sm:px-4 sm:py-6 {{ $card['card'] }}">
                <span class="text-2xl font-bold leading-none tracking-tight tabular-nums sm:text-3xl {{ $card['value'] }}">
                    {{ $summary[$key] ?? 0 }}
                </span>
                <p class="mt-2 text-xs font-medium text-slate-600 sm:text-sm">
                    {{ $card['label'] }}
                </p>
            </div>
        @endforeach
    </div>
</section>