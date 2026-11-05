@props([
    'model',
    'id',
    'label',
    'placeholder',
    'hint',
    'confirmation' => false,
])

<div>
    <div class="mb-2 flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="text-sm font-semibold text-slate-800">
            {{ $label }} <span class="text-red-500">*</span>
        </label>

        @if ($confirmation)
            <span x-show="passwordsMatch" x-cloak
                class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                ✓ Password cocok
            </span>
        @else
            <span class="text-xs text-slate-500">
                Kekuatan:
                <span x-text="strengthLabel"
                    x-bind:class="strengthLabel === 'Lemah' ? 'text-red-600' : (strengthLabel === 'Belum diisi' ? 'text-slate-500' : 'text-green-600')"></span>
            </span>
        @endif
    </div>

    <div class="relative">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
            class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
            <rect x="5" y="10" width="14" height="11" rx="2" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
        </svg>

        <input id="{{ $id }}" type="password" wire:model="{{ $model }}"
            x-ref="{{ $confirmation ? 'confirmInput' : 'passwordInput' }}"
            x-bind:type="visible['{{ $model }}'] ? 'text' : 'password'"
            x-on:input="changed()"
            autocomplete="new-password" minlength="8" maxlength="128"
            placeholder="{{ $placeholder }}" required
            class="w-full rounded-xl border border-transparent bg-[#EEF3FF] py-3 pl-11 pr-12 text-sm text-slate-800 outline-none transition-colors placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100" />

        <x-ui.password-toggle
            :visible="'visible[' . json_encode($model) . ']'"
            :toggle="'toggle(' . json_encode($model) . ')'"
        />
    </div>

    @error($model)
        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
    @enderror

    <p class="mt-2 text-xs text-slate-500">{{ $hint }}</p>

    @if ($confirmation)
        <p x-show="hasConfirmation && !passwordsMatch" x-cloak class="mt-2 text-xs text-red-600">
            Password belum cocok.
        </p>
    @endif
</div>