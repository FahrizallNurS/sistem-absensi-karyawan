@props([
    'label',
    'selectAction',
    'clearAction',
    'selected' => null,
    'error' => null,
    'required' => false,
    'accept' => 'image/*',
    'prompt' => 'Unggah file',
    'hint' => null,
    'button' => 'Pilih File',
])

<div x-data {{ $attributes->class(['min-w-0']) }}>

    <p class="text-sm font-semibold text-slate-900">
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </p>

    {{-- Input tidak mengunggah isi file; hanya nama dan ukuran yang dikirim --}}
    <input
        type="file"
        x-ref="input"
        accept="{{ $accept }}"
        class="hidden"
        aria-label="Pilih {{ $label }}"
        x-on:change="
            const file = $event.target.files?.[0];

            if (file) {
                $wire.{{ $selectAction }}(file.name, file.size);
            }

            $event.target.value = '';
        "
    />

    @if (is_array($selected))
        {{-- File terpilih --}}
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50 p-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="rounded-lg bg-white p-2 text-blue-600">
                    <x-ui.icon name="image" class="h-5 w-5" />
                </span>

                <div class="min-w-0">
                    <p
                        class="truncate text-sm font-semibold text-slate-900"
                        title="{{ $selected['name'] }}"
                    >
                        {{ $selected['name'] }}
                    </p>

                    <p class="text-xs text-slate-500">
                        {{ $selected['size'] }} · Disiapkan (Simulasi)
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
            >
                {{ $button }}
            </x-ui.button>
        </div>
    @endif

    @if (filled($error))
        <p role="alert" class="mt-2 text-xs text-red-600">
            {{ $error }}
        </p>
    @endif
</div>
