@props([
    'options',
    'hasActiveFilters' => false,
    'id' => 'attendance-status',
])

<div class="flex flex-wrap items-center gap-2">
    <div class="relative">
        <label for="{{ $id }}" class="sr-only">
            Filter status presensi
        </label>

        <select
            id="{{ $id }}"
            wire:model.live="status"
            class="h-10 cursor-pointer appearance-none rounded-xl
                   border border-slate-200 bg-white pl-3 pr-9
                   text-sm text-slate-700 outline-none transition
                   focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
        >
            <option value="">Semua Status</option>

            @foreach ($options as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>

        <x-ui.icon
            name="chevron-down"
            class="pointer-events-none absolute right-3 top-1/2
                   h-4 w-4 -translate-y-1/2 text-slate-400"
        />
    </div>

    @if ($hasActiveFilters)
        <x-ui.button variant="outline" size="sm" wire:click="clearFilters">
            <x-ui.icon name="rotate-ccw" class="h-4 w-4" />
            Reset
        </x-ui.button>
    @endif
</div>