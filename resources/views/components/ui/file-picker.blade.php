@props([
    'label',
    'model',
    'clearAction',
    'selected' => null,
    'error' => null,
    'required' => false,
    'accept' => 'image/*',
    'prompt' => 'Unggah file',
    'hint' => null,
    'button' => 'Pilih File',
])

<div
    x-data="{ uploading: false, progress: 0 }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    x-on:livewire-upload-finish="uploading = false"
    x-on:livewire-upload-error="uploading = false"
    {{ $attributes->class(['min-w-0']) }}
>

    <p class="text-sm font-semibold text-slate-900">
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </p>

    {{-- Input sungguhan: Livewire mengunggah file ke properti $model --}}
    <input
        type="file"
        x-ref="input"
        wire:model="{{ $model }}"
        accept="{{ $accept }}"
        class="hidden"
        aria-label="Pilih {{ $label }}"
    />

    @if ($selected !== null)
        {{-- File terpilih --}}
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50 p-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="rounded-lg bg-white p-2 text-blue-600">
                    <x-ui.icon name="image" class="h-5 w-5" />
                </span>

                <div class="min-w-0">
                    <p
                        class="truncate text-sm font-semibold text-slate-900"
                        title="{{ $selected->getClientOriginalName() }}"
                    >
                        {{ $selected->getClientOriginalName() }}
                    </p>

                    <p class="text-xs text-slate-500">
                        {{ \Illuminate\Support\Number::fileSize($selected->getSize(), precision: 1) }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 gap-2">
                <x-ui.button
                    variant="outline"
                    size="sm"
                    x-on:click="$refs.input.click()"
                >
                    Ganti
                </x-ui.button>

                <x-ui.button
                    variant="danger-outline"
                    size="sm"
                    x-on:click="$wire.{{ $clearAction }}()"
                >
                    Hapus
                </x-ui.button>
            </div>
        </div>
    @else
        {{-- Belum ada file --}}
        <div @class([
            'mt-3 flex flex-col items-center rounded-xl border-2 border-dashed px-4 py-6 text-center',
            'border-slate-300 bg-slate-50' => blank($error),
            'border-red-300 bg-red-50/40' => filled($error),
        ])>
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                <x-ui.icon name="upload" class="h-5 w-5" />
            </span>

            <p class="mt-3 text-sm font-medium text-slate-800">
                {{ $prompt }}
            </p>

            @if ($hint)
                <p class="mt-1 text-xs text-slate-500">
                    {{ $hint }}
                </p>
            @endif

            <x-ui.button
                variant="soft"
                size="sm"
                class="mt-3"
                x-on:click="$refs.input.click()"
                x-bind:disabled="uploading"
            >
                <span x-show="! uploading">{{ $button }}</span>
                <span x-show="uploading" x-cloak>Mengunggah <span x-text="progress"></span>%</span>
            </x-ui.button>
        </div>
    @endif

    @if (filled($error))
        <p role="alert" class="mt-2 text-xs text-red-600">
            {{ $error }}
        </p>
    @endif
</div>