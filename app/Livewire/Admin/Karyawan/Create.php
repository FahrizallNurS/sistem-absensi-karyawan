<?php

namespace App\Livewire\Admin\Karyawan;

use App\Actions\Employees\FinalizeEmployeeRegistration;
use App\Services\Employees\EmployeeRegistrationDraft;
use App\Support\Employees\EmployeeRegistrationPresentation;
use App\Support\Employees\EmployeeRegistrationRules;
use App\Support\Employees\RegistrationSchema;
use Illuminate\Support\Facades\Auth;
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
    public int $currentStep = RegistrationSchema::STEP_BIODATA;

    #[Locked]
    public bool $registrationComplete = false;

    #[Locked]
    public array $documents = [];

    public string $saveState = 'saved';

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

    // Penampung file fisik sementara milik Livewire
    public $profilePhoto = null;
    public $ktpPhoto = null;
    public $kkPhoto = null;

    /* ---------------------------------------------------------------
     | Pemulihan draft
     * ------------------------------------------------------------- */

    public function mount(): void
    {
        $adminId = (int) Auth::id();
        $draft = EmployeeRegistrationDraft::activeFor($adminId)
            ?? EmployeeRegistrationDraft::start($adminId);

        $this->draftId = $draft->id();
        $this->restoreFromDraft($draft->data());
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
        
        // File fisik hanya ada di upload sementara, belum dapat dipulihkan dari metadata draft
        unset($this->documents['pasfoto'], $this->documents['ktp'], $this->documents['kk']);
        
        $this->accountEmail = (string) ($draft['account']['email'] ?? '');
        $this->fingerprintSlot = (string) ($draft['account']['fingerprint_slot'] ?? '');

        // Password tidak pernah berada di draft
        $step = max(
            RegistrationSchema::STEP_BIODATA,
            min(RegistrationSchema::totalSteps(), (int) ($draft['step'] ?? 1))
        );

        if ($step === RegistrationSchema::STEP_REVIEW) {
            $step = RegistrationSchema::STEP_ACCOUNT;
            $this->drafts()->setStep($step);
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
        $this->persistDraft(fn () => $this->drafts()->saveFields([$key => $value]));
    }

    public function continueToDocuments(): void
    {
        $this->onStep(RegistrationSchema::STEP_BIODATA, function (): void {
            $validated = $this->validateBiodata();

            $this->persistDraft(function () use ($validated): void {
                $this->drafts()->saveFields($validated['form']);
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

        $this->validateProfilePhoto();

        $this->documents['pasfoto'] = [
            'name' => $this->profilePhoto->getClientOriginalName(),
            'size_bytes' => $this->profilePhoto->getSize(),
            'simulated' => false,
        ];
    }

    public function updatedKtpPhoto(): void
    {
        $this->resetValidation('ktpPhoto');

        if ($this->ktpPhoto === null) {
            unset($this->documents['ktp']);
            return;
        }

        $this->validate(['ktpPhoto' => EmployeeRegistrationRules::document('ktp')]);

        $this->documents['ktp'] = [
            'name' => $this->ktpPhoto->getClientOriginalName(),
            'size_bytes' => $this->ktpPhoto->getSize(),
            'simulated' => false,
        ];
    }

    public function updatedKkPhoto(): void
    {
        $this->resetValidation('kkPhoto');

        if ($this->kkPhoto === null) {
            unset($this->documents['kk']);
            return;
        }

        $this->validate(['kkPhoto' => EmployeeRegistrationRules::document('kk')]);

        $this->documents['kk'] = [
            'name' => $this->kkPhoto->getClientOriginalName(),
            'size_bytes' => $this->kkPhoto->getSize(),
            'simulated' => false,
        ];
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
                $this->drafts()->saveAccountData([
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
            app(FinalizeEmployeeRegistration::class)->handle(
                $this->drafts(),
                [
                    'biodata' => $biodata['form'],
                    'documents' => $this->documents,
                    'account' => $account,
                ],
                $this->profilePhoto,
                $this->ktpPhoto,
                $this->kkPhoto
            );
        } catch (ValidationException $exception) {
            $this->changeStep(RegistrationSchema::STEP_ACCOUNT, clearErrors: false);
            throw $exception;
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
            return;
        }

        $this->registrationComplete = true;
        
        $this->profilePhoto = null;
        $this->ktpPhoto = null;
        $this->kkPhoto = null;
        
        $this->clearCredentials();
        $this->resetValidation();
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
        $this->accountEmail = mb_strtolower(trim($this->accountEmail));
        $this->fingerprintSlot = trim($this->fingerprintSlot);

        return $this->validate(
            EmployeeRegistrationRules::account(),
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );
    }

    private function validateProfilePhoto(): void
    {
        $this->validate(
            ['profilePhoto' => EmployeeRegistrationRules::document('pasfoto')],
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );
    }

    private function validateDocuments(): bool
    {
        try {
            if ($this->profilePhoto) {
                $this->validateProfilePhoto();
            }
            if ($this->ktpPhoto) {
                $this->validate(['ktpPhoto' => EmployeeRegistrationRules::document('ktp')]);
            }
            if ($this->kkPhoto) {
                $this->validate(['kkPhoto' => EmployeeRegistrationRules::document('kk')]);
            }
            return true;
        } catch (ValidationException) {
            return false;
        }
    }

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
            $this->persistDraft(fn () => $this->drafts()->saveAccountData([
                $field => $this->{$property},
            ]));
        });
    }

    private function onStep(int $step, callable $action): void
    {
        if ($this->isOnStep($step)) {
            $action();
        }
    }

    private function isOnStep(int $step): bool
    {
        return ! $this->registrationComplete && $this->currentStep === $step;
    }

    private function applyStep(int $step, bool $clearErrors = true): void
    {
        $this->drafts()->setStep($step);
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
        return EmployeeRegistrationDraft::open((int) Auth::id(), $this->draftId);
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
            
            // Variabel file dokumen diteruskan agar tersedia untuk preview di form step-documents.blade.php
            'profilePhoto' => $this->profilePhoto,
            'ktpPhoto' => $this->ktpPhoto,
            'kkPhoto' => $this->kkPhoto,
        ]);
    }
}