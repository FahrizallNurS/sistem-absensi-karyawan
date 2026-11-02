<?php

namespace App\Livewire\Admin\Karyawan;

use App\Actions\Employees\FinalizeEmployeeRegistration;
use App\Services\Employees\EmployeeRegistrationDraft;
use App\Support\Employees\EmployeeRegistrationPresentation;
use App\Support\Employees\EmployeeRegistrationRules;
use App\Support\Employees\RegistrationAccountAvailability;
use App\Support\Employees\RegistrationSchema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Tambah Karyawan | Presensi Pintar',
])]
class Create extends Component
{
    use WithFileUploads;
    #[Locked]
    public string $draftId;

    #[Locked]
    public bool $draftReady = false;

    #[Locked]
    public int $currentStep = RegistrationSchema::STEP_BIODATA;

    #[Locked]
    public bool $registrationComplete = false;

    #[Locked]
    public array $documents = [];

    public string $saveState = 'loading';

    public array $form = [
        'name' => '',
        'gender' => '',
        'phone' => '',
        'position' => '',
        'address' => '',
    ];

    public string $accountEmail = '';
    public string $fingerprintSlot = '';
    public string $password = '';
    public string $passwordConfirmation = '';

    // File sementara Livewire, tidak disimpan sebagai metadata draft.
    public $profilePhoto = null;

    public function mount(): void
    {
        $this->draftId = (string) Str::uuid();
    }

    /* ---------------------------------------------------------------
     | Pemulihan draft
     * ------------------------------------------------------------- */

    public function resumeDraft(?string $previousId = null): string
    {
        if ($this->registrationComplete) {
            return $this->draftId;
        }

        $drafts = $this->drafts();

        if ($previousId && Str::isUuid($previousId)) {
            $this->draftId = $previousId;
        }

        $draft = $drafts->find($this->draftId);

        if ($draft === null) {
            $drafts->save($this->draftId, $this->form);
        } else {
            $this->restoreFromDraft($draft);
        }

        $this->clearCredentials();
        $this->draftReady = true;
        $this->saveState = 'saved';

        return $this->draftId;
    }

    private function restoreFromDraft(array $draft): void
    {
        $this->form = array_replace($this->form, array_intersect_key(
            $draft['fields'] ?? [],
            array_flip(RegistrationSchema::BIODATA_FIELDS)
        ));
        $this->documents = array_intersect_key(
            $draft['documents'] ?? [],
            array_flip(RegistrationSchema::documentKeys())
        );
        // Pilihan pasfoto lama hanya simulasi; file aslinya tidak dapat dipulihkan.
        unset($this->documents['pasfoto']);
        $this->accountEmail = (string) ($draft['account']['email'] ?? '');
        $this->fingerprintSlot = (string) ($draft['account']['fingerprint_slot'] ?? '');

        // Password tidak pernah berada di draft, jadi review harus dimulai ulang.
        $step = max(
            RegistrationSchema::STEP_BIODATA,
            min(RegistrationSchema::totalSteps(), (int) ($draft['step'] ?? 1))
        );

        if ($step === RegistrationSchema::STEP_REVIEW) {
            $step = RegistrationSchema::STEP_ACCOUNT;
            $this->drafts()->setStep($this->draftId, $step);
        }

        $this->currentStep = $step;
    }

    /* ---------------------------------------------------------------
     | Langkah 1 - Biodata
     * ------------------------------------------------------------- */

    public function updatedForm(mixed $value, ?string $key = null): void
    {
        if (
            ! $this->isOnStep(RegistrationSchema::STEP_BIODATA)
            || ! in_array($key, RegistrationSchema::BIODATA_FIELDS, true)
        ) {
            return;
        }

        $this->resetValidation('form.'.$key);
        $this->persistDraft(fn () => $this->drafts()->updateField($this->draftId, $key, $value));
    }

    public function continueToDocuments(): void
    {
        $this->onStep(RegistrationSchema::STEP_BIODATA, function (): void {
            $validated = $this->validateBiodata();

            $this->persistDraft(function () use ($validated): void {
                $this->drafts()->save($this->draftId, $validated['form']);
                $this->applyStep(RegistrationSchema::STEP_DOCUMENTS);
            });
        });
    }

    /* ---------------------------------------------------------------
     | Langkah 2 - Dokumen
     * ------------------------------------------------------------- */

    public function backToBiodata(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_DOCUMENTS,
            fn () => $this->changeStep(RegistrationSchema::STEP_BIODATA)
        );
    }

    public function updatedProfilePhoto(): void
    {
        $this->resetValidation('profilePhoto');

        if ($this->profilePhoto === null) {
            unset($this->documents['pasfoto']);
            return;
        }

        $this->validate([
            'profilePhoto' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $this->documents['pasfoto'] = [
            'name' => $this->profilePhoto->getClientOriginalName(),
            'size_bytes' => $this->profilePhoto->getSize(),
            'simulated' => false,
        ];
    }

    public function selectDocument(string $type, string $filename, int $size): void
    {
        $this->onStep(RegistrationSchema::STEP_DOCUMENTS, function () use ($type, $filename, $size): void {
            if ($type === 'pasfoto' || ! in_array($type, RegistrationSchema::documentKeys(), true)) {
                return;
            }

            $filename = basename(str_replace('\\', '/', trim($filename)));
            $error = EmployeeRegistrationRules::documentError($filename, $size);
            $this->resetValidation('documents.'.$type);

            if ($error !== null) {
                $this->addError('documents.'.$type, $error);

                return;
            }

            $this->persistDraft(function () use ($type, $filename, $size): void {
                $this->drafts()->saveDocumentSelection($this->draftId, $type, $filename, $size);
                $this->documents[$type] = [
                    'name' => $filename,
                    'size_bytes' => $size,
                    'simulated' => true,
                ];
            });
        });
    }

    public function continueToAccount(): void
    {
        $this->onStep(RegistrationSchema::STEP_DOCUMENTS, function (): void {
            if ($this->validateDocuments()) {
                $this->changeStep(RegistrationSchema::STEP_ACCOUNT);
            }
        });
    }

    /* ---------------------------------------------------------------
     | Langkah 3 - Akun & ID-Slot
     * ------------------------------------------------------------- */

    public function backToDocuments(): void
    {
        $this->onStep(RegistrationSchema::STEP_ACCOUNT, function (): void {
            $this->clearCredentials();
            $this->changeStep(RegistrationSchema::STEP_DOCUMENTS);
        });
    }

    public function updatedAccountEmail(): void
    {
        $this->saveAccountDraftField('email', 'accountEmail');
    }

    public function updatedFingerprintSlot(): void
    {
        $this->saveAccountDraftField('fingerprint_slot', 'fingerprintSlot');
    }

    public function continueToReview(): void
    {
        $this->onStep(RegistrationSchema::STEP_ACCOUNT, function (): void {
            $account = $this->validatedAccount();

            $this->persistDraft(function () use ($account): void {
                $this->drafts()->saveAccountData($this->draftId, [
                    'email' => $account['accountEmail'],
                    'fingerprint_slot' => $account['fingerprintSlot'],
                ]);
                $this->applyStep(RegistrationSchema::STEP_REVIEW);
            });
        });
    }

    /* ---------------------------------------------------------------
     | Langkah 4 - Review & finalisasi
     * ------------------------------------------------------------- */

    public function editRegistrationStep(int $step): void
    {
        $editable = [
            RegistrationSchema::STEP_BIODATA,
            RegistrationSchema::STEP_DOCUMENTS,
            RegistrationSchema::STEP_ACCOUNT,
        ];

        if (! $this->isOnStep(RegistrationSchema::STEP_REVIEW) || ! in_array($step, $editable, true)) {
            return;
        }

        $this->changeStep($step);

        if ($this->currentStep === $step) {
            $this->clearCredentials();
        }
    }

    public function finalizeRegistration(): void
    {
        if (! $this->isOnStep(RegistrationSchema::STEP_REVIEW)) {
            return;
        }

        $biodata = $this->validatingStep(
            RegistrationSchema::STEP_BIODATA,
            fn () => $this->validateBiodata()
        );

        if (! $this->validateDocuments()) {
            $this->changeStep(RegistrationSchema::STEP_DOCUMENTS, clearErrors: false);

            return;
        }

        $account = $this->validatingStep(
            RegistrationSchema::STEP_ACCOUNT,
            fn () => $this->validatedAccount()
        );

        try {
            app(FinalizeEmployeeRegistration::class)->handle($this->draftId, [
                'biodata' => $biodata['form'],
                'documents' => $this->documents,
                'account' => $account,
            ], $this->profilePhoto);
        } catch (ValidationException $exception) {
            // Saat backend terhubung, konflik email/slot kembali ke form akun.
            $this->changeStep(RegistrationSchema::STEP_ACCOUNT, clearErrors: false);

            throw $exception;
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);

            return;
        }

        $this->registrationComplete = true;
        $this->profilePhoto = null;
        $this->clearCredentials();
        $this->resetValidation();
        $this->dispatch('employee-registration-finished');
    }

    /* ---------------------------------------------------------------
     | Validasi
     * ------------------------------------------------------------- */

    private function validateBiodata(): array
    {
        return $this->validate(
            EmployeeRegistrationRules::biodata(),
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );
    }

    private function validatedAccount(): array
    {
        $account = $this->validate(
            EmployeeRegistrationRules::account(),
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );

        $email = mb_strtolower(trim($account['accountEmail']));

        if ($this->emailTaken($email)) {
            throw ValidationException::withMessages([
                'accountEmail' => 'Email sudah digunakan karyawan lain.',
            ]);
        }

        $this->accountEmail = $email;
        $this->fingerprintSlot = (string) ($account['fingerprintSlot'] ?? '');
        $account['accountEmail'] = $email;

        return $account;
    }

    /** Kegagalan sumber data tidak boleh menjadi 500; ubah menjadi galat form. */
    private function emailTaken(string $email): bool
    {
        try {
            return app(RegistrationAccountAvailability::class)->emailTaken($email);
        } catch (Throwable $exception) {
            report($exception);
            $this->saveState = 'error';

            throw ValidationException::withMessages([
                'draft' => 'Pemeriksaan email gagal. Coba lagi tanpa menutup halaman.',
            ]);
        }
    }

    private function validateDocuments(): bool
    {
        // Dokumen opsional. Pasfoto nyata tetap divalidasi saat dipilih.
        try {
            $this->validate([
                'profilePhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            ]);
            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    /** Jalankan validator; bila gagal, kembalikan wizard ke langkah terkait. */
    private function validatingStep(int $step, callable $validator): array
    {
        try {
            return $validator();
        } catch (ValidationException $exception) {
            $this->changeStep($step, clearErrors: false);

            throw $exception;
        }
    }

    /* ---------------------------------------------------------------
     | Navigasi, draft, dan penanganan error
     * ------------------------------------------------------------- */

    private function saveAccountDraftField(string $field, string $property): void
    {
        $this->onStep(RegistrationSchema::STEP_ACCOUNT, function () use ($field, $property): void {
            $this->resetValidation($property);
            $this->persistDraft(fn () => $this->drafts()->updateAccountField(
                $this->draftId, $field, $this->{$property}
            ));
        });
    }

    /** Jalankan aksi hanya jika wizard sedang berada di langkah yang diizinkan. */
    private function onStep(int $step, callable $action): void
    {
        if ($this->isOnStep($step)) {
            $action();
        }
    }

    private function isOnStep(int $step): bool
    {
        return $this->draftReady && ! $this->registrationComplete && $this->currentStep === $step;
    }

    /** Simpan langkah ke draft dan perbarui state (tanpa pembungkus error). */
    private function applyStep(int $step, bool $clearErrors = true): void
    {
        $this->drafts()->setStep($this->draftId, $step);
        $this->currentStep = $step;

        if ($clearErrors) {
            $this->resetValidation();
        }
    }

    private function changeStep(int $step, bool $clearErrors = true): void
    {
        $this->persistDraft(fn () => $this->applyStep($step, $clearErrors));
    }

    private function clearCredentials(): void
    {
        $this->password = '';
        $this->passwordConfirmation = '';
    }

    private function persistDraft(callable $operation): void
    {
        try {
            $operation();
            $this->saveState = 'saved';
            $this->resetValidation('draft');
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    private function handleSaveError(Throwable $exception): void
    {
        report($exception);
        $this->saveState = 'error';
        $this->addError('draft', 'Draft gagal diproses. Coba lagi tanpa menutup halaman.');
    }

    private function drafts(): EmployeeRegistrationDraft
    {
        return app(EmployeeRegistrationDraft::class);
    }

    public function render(): View
    {
        $presenter = app(EmployeeRegistrationPresentation::class);

        return view('livewire.admin.karyawan.create', [
            'totalSteps' => RegistrationSchema::totalSteps(),
            'selectedCount' => count($this->documents),
            'progress' => $presenter->progress($this->currentStep, $this->registrationComplete),
            'summary' => $presenter->summary(
                $this->form, $this->documents, $this->accountEmail, $this->fingerprintSlot
            ),
            'accountEmailValid' => filter_var($this->accountEmail, FILTER_VALIDATE_EMAIL) !== false,
        ]);
    }
}
