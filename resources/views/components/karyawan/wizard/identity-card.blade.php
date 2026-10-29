@props(['summary'])

<div class="flex flex-wrap items-center gap-4 rounded-2xl bg-[#EEF3FF] p-4">
    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-200 text-xl font-bold text-blue-800">
        {{ $summary['initial'] }}
    </div>
    <div class="min-w-0 flex-1">
        <p class="truncate font-bold text-slate-900">{{ $summary['name'] }}</p>
        <p class="mt-1 text-sm text-blue-700">{{ $summary['position'] }}</p>
        <p class="mt-1 break-all text-xs text-slate-500">{{ $summary['email'] }}</p>
    </div>
    <div class="rounded-xl bg-white px-4 py-2 text-center">
        <p class="text-[11px] text-slate-500">ID-Slot</p>
        <p class="text-lg font-bold text-blue-700">#{{ $summary['fingerprintSlot'] }}</p>
    </div>
</div>
