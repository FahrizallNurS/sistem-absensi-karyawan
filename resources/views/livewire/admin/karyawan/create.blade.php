<div
    x-data="employeeRegistrationDraft"
    x-init="initializeDraft()"
    x-on:employee-registration-finished.window="finishDraft()"
    class="mx-auto w-full max-w-[960px] px-6 py-7 xl:px-8"
>
    {{-- Breadcrumb --}}
    <x-ui.breadcrumb
        class="mb-6"
        :items="[
            [
                'label' => 'Karyawan',
                'url' => route('admin.karyawan.index'),
            ],
            [
                'label' => 'Tambah Karyawan',
            ],
        ]"
    />

    {{-- Header Wizard --}}
    <header class="mb-6">

        {{-- Badge dan Auto Save --}}
        <div class="mb-3 flex flex-wrap items-center gap-2">

            <span
                class="rounded-full bg-indigo-100
                       px-3 py-1 text-[11px]
                       font-semibold text-blue-800"
            >
                FORMULIR PENDAFTARAN
            </span>

            <div
                aria-live="polite"
                class="rounded-full bg-blue-50
                       px-3 py-1 text-xs
                       font-medium text-slate-600"
            >
                <span x-show="!ready && !startupError">
                    Memulihkan draft...
                </span>

                <span
                    x-show="startupError"
                    x-cloak
                    class="text-red-600"
                >
                    Gagal memulihkan draft
                </span>

                <span x-show="ready" x-cloak>

                    <span
                        wire:loading
                        wire:target="form,accountEmail,selectDocument,continueToDocuments,continueToAccount,continueToReview,editRegistrationStep"
                        class="text-blue-700"
                    >
                        Memproses...
                    </span>

                    <span
                        wire:loading.remove
                        wire:target="form,accountEmail,selectDocument,continueToDocuments,continueToAccount,continueToReview,editRegistrationStep"
                    >
                        <span
                            wire:dirty
                            wire:target="form,accountEmail"
                            class="text-amber-700"
                        >
                            Perubahan belum tersimpan
                        </span>

                        <span
                            wire:dirty.remove
                            wire:target="form,accountEmail"
                        >
                            @if ($saveState === 'saved')

                                <span class="text-green-700">
                                    ● Draft tersimpan otomatis
                                </span>

                            @else

                                <span class="text-red-600">
                                    ● Gagal menyimpan draft
                                </span>

                            @endif
                        </span>
                    </span>

                </span>
            </div>
        </div>

        {{-- Judul dan nomor langkah --}}
        <div
            class="flex items-center justify-between gap-5"
        >
            <div>
                <h1
                    class="text-3xl font-bold
                           tracking-tight text-slate-900"
                >
                    Tambah Karyawan
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    Lengkapi informasi untuk membuat akun karyawan.
                    Field yang belum didukung database bersifat opsional.
                </p>
            </div>

            <span
                class="shrink-0 rounded-xl bg-blue-50
                       px-4 py-2 text-xs font-semibold
                       text-slate-700"
            >
                @if ($registrationComplete)
                    Selesai
                @else
                    Langkah {{ $currentStep }} dari {{ $totalSteps }}
                @endif
            </span>
        </div>
    </header>

    {{-- Progress --}}
    <x-karyawan.wizard.progress :progress="$progress" />

    {{-- Pemulihan draft --}}
    <div
        x-show="!ready && !startupError"
        class="mt-7 rounded-2xl border
               border-blue-100 bg-white
               px-6 py-12 text-center"
    >
        <p class="text-sm text-slate-600">
            Memulihkan draft pendaftaran...
        </p>
    </div>

    {{-- Error pemulihan --}}
    <div
        x-show="startupError"
        x-cloak
        class="mt-7 rounded-2xl border
               border-red-200 bg-red-50 p-6"
    >
        <p class="font-semibold text-red-700">
            Draft belum dapat dimuat.
        </p>

        <p class="mt-2 text-sm text-red-600">
            Periksa server Laravel dan coba lagi.
            Data sebelumnya tidak dihapus.
        </p>

        <button
            type="button"
            x-on:click="initializeDraft()"
            class="mt-4 rounded-lg bg-red-600
                   px-4 py-2 text-sm
                   font-semibold text-white"
        >
            Coba Lagi
        </button>
    </div>

    {{-- Konten Wizard --}}
    <div x-show="ready" x-cloak class="mt-7">

        @if ($registrationComplete)

            <div wire:key="wizard-complete">
                <x-karyawan.wizard.success :summary="$summary" />
            </div>

        @else

            @switch($currentStep)

                @case(1)

                    <div wire:key="wizard-step-1">
                        <x-karyawan.wizard.step-biodata />
                    </div>

                    @break

                @case(2)

                    <div wire:key="wizard-step-2">
                        <x-karyawan.wizard.step-documents
                            :documents="$documents"
                            :selected-count="$selectedCount"
                            :profile-photo="$profilePhoto"
                        />
                    </div>

                    @break

                @case(3)

                    <div wire:key="wizard-step-3">
                        <x-karyawan.wizard.step-account
                            :email-valid="$accountEmailValid"
                        />
                    </div>

                    @break

                @case(4)

                    <div wire:key="wizard-step-4">
                        <x-karyawan.wizard.registration-summary
                            :summary="$summary"
                        />
                    </div>

                    @break

            @endswitch

        @endif

        {{-- Error draft --}}
        @error('draft')
            <div
                role="alert"
                class="mt-5 rounded-xl border
                       border-red-200 bg-red-50
                       px-5 py-4 text-sm text-red-700"
            >
                {{ $message }}
            </div>
        @enderror

    </div>
</div>
