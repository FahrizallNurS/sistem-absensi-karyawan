<?php

namespace App\Livewire\Admin\Karyawan;

use App\Actions\Employees\FinalizeEmployeeRegistration;
use App\Services\Employees\EmployeeRegistrationDraft;
use App\Support\Employees\EmployeeRegistrationPresentation;
use App\Support\Employees\EmployeeRegistrationRules;
use App\Support\Employees\FingerprintSlotAvailability;
use App\Support\Employees\RegistrationSchema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;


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

    public ?TemporaryUploadedFile $profilePhoto = null;

    public ?TemporaryUploadedFile $ktpPhoto = null;

    public ?TemporaryUploadedFile   $kkPhoto = null;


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
        $this->form = array_replace(
            $this->form,
            array_intersect_key(
                $draft['fields'] ?? [],
                array_flip(RegistrationSchema::BIODATA_FIELDS)
            )
        );

        $this->documents = array_intersect_key(
            $draft['documents'] ?? [],
            array_flip(RegistrationSchema::documentKeys())
        );

        /*
         * Temporary upload Livewire tidak dapat dipulihkan
         * hanya dari metadata draft.
         *
         * Karena itu, dokumen harus diunggah ulang setelah refresh.
         */
        unset(
            $this->documents['pasfoto'],
            $this->documents['ktp'],
            $this->documents['kk']
        );

        $this->accountEmail = (string) (
            $draft['account']['email'] ?? ''
        );

        $this->fingerprintSlot = (string) (
            $draft['account']['fingerprint_slot'] ?? ''
        );

        // Password tidak pernah disimpan dalam draft.
        $step = max(
            RegistrationSchema::STEP_BIODATA,
            min(
                RegistrationSchema::totalSteps(),
                (int) ($draft['step'] ?? 1)
            )
        );

        if ($step === RegistrationSchema::STEP_REVIEW) {
            $step = RegistrationSchema::STEP_ACCOUNT;

            $this->drafts()->setStep($step);
        }

        $this->currentStep = $step;
    }

    public function updatedForm(
        mixed $value,
        ?string $key = null
    ): void {
        if (
            ! $this->isOnStep(RegistrationSchema::STEP_BIODATA)
            || ! in_array($key, RegistrationSchema::BIODATA_FIELDS, true)
        ) {
            return;
        }

        $this->resetValidation('form.'.$key);

        $this->persistDraft(
            fn () => $this->drafts()->saveFields([
                $key => $value,
            ])
        );
    }

    public function continueToDocuments(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_BIODATA,
            function (): void {
                $validated = $this->validateBiodata();

                $this->persistDraft(function () use ($validated): void {
                    $this->drafts()->saveFields($validated['form']);

                    $this->applyStep(
                        RegistrationSchema::STEP_DOCUMENTS
                    );
                });
            }
        );
    }

    public function backToBiodata(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_DOCUMENTS,
            fn () => $this->changeStep(
                RegistrationSchema::STEP_BIODATA
            )
        );
    }

    public function updatedProfilePhoto(): void
    {
        $this->updateDocument(
            'pasfoto',
            'profilePhoto'
        );
    }

    public function updatedKtpPhoto(): void
    {
        $this->updateDocument(
            'ktp',
            'ktpPhoto'
        );
    }

    public function updatedKkPhoto(): void
    {
        $this->updateDocument(
            'kk',
            'kkPhoto'
        );
    }

    private function updateDocument(
        string $type,
        string $property
    ): void {
        $this->resetValidation($property);

        $file = $this->{$property};

        if ($file === null) {
            unset($this->documents[$type]);

            return;
        }

        // Hapus metadata lama sebelum memvalidasi file pengganti.
        unset($this->documents[$type]);

        $this->validate(
            [
                $property => EmployeeRegistrationRules::document($type),
            ],
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );

        $this->storeDocumentMetadata(
            $type,
            $file
        );
    }

    private function storeDocumentMetadata(
        string $type,
        UploadedFile $file
    ): void {
        $this->documents[$type] = [
            'name' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'simulated' => false,
        ];
    }

    public function continueToAccount(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_DOCUMENTS,
            function (): void {
                if (! $this->validateDocuments()) {
                    return;
                }

                $this->changeStep(
                    RegistrationSchema::STEP_ACCOUNT
                );
            }
        );
    }

    public function backToDocuments(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_ACCOUNT,
            function (): void {
                $this->clearCredentials();

                $this->changeStep(
                    RegistrationSchema::STEP_DOCUMENTS
                );
            }
        );
    }

    public function updatedAccountEmail(): void
    {
        $this->saveAccountDraftField(
            'email',
            'accountEmail'
        );
    }

    public function updatedFingerprintSlot(): void
    {
        // Hanya angka, maksimal 3 digit. Nol di depan dipertahankan ("001").
        $this->fingerprintSlot = substr(
            (string) preg_replace('/\D/', '', $this->fingerprintSlot),
            0,
            RegistrationSchema::SLOT_DIGITS
        );

        $this->saveAccountDraftField(
            'fingerprint_slot',
            'fingerprintSlot'
        );
    }

    public function selectFingerprintSlot(int $slot): void
    {
        if (
            ! $this->isOnStep(RegistrationSchema::STEP_ACCOUNT)
            || ! app(FingerprintSlotAvailability::class)->isAvailable($slot)
        ) {
            return;
        }

        $this->fingerprintSlot = RegistrationSchema::formatSlot($slot);

        $this->saveAccountDraftField(
            'fingerprint_slot',
            'fingerprintSlot'
        );
    }

    public function continueToReview(): void
    {
        $this->onStep(
            RegistrationSchema::STEP_ACCOUNT,
            function (): void {
                $account = $this->validatedAccount();

                $this->persistDraft(function () use ($account): void {
                    $this->drafts()->saveAccountData([
                        'email' => $account['accountEmail'],
                        'fingerprint_slot' => $account['fingerprintSlot'],
                    ]);

                    $this->applyStep(
                        RegistrationSchema::STEP_REVIEW
                    );
                });
            }
        );
    }

    public function editRegistrationStep(int $step): void
    {
        $editable = [
            RegistrationSchema::STEP_BIODATA,
            RegistrationSchema::STEP_DOCUMENTS,
            RegistrationSchema::STEP_ACCOUNT,
        ];

        if (
            ! $this->isOnStep(RegistrationSchema::STEP_REVIEW)
            || ! in_array($step, $editable, true)
        ) {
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
            $this->changeStep(
                RegistrationSchema::STEP_DOCUMENTS,
                clearErrors: false
            );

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
            $errors = $exception->errors();

            $documentErrorKeys = [
                'profilePhoto',
                'ktpPhoto',
                'kkPhoto',
            ];

            $hasDocumentError = count(
                array_intersect(
                    array_keys($errors),
                    $documentErrorKeys
                )
            ) > 0;

            $targetStep = $hasDocumentError
                ? RegistrationSchema::STEP_DOCUMENTS
                : RegistrationSchema::STEP_ACCOUNT;

            $this->changeStep(
                $targetStep,
                clearErrors: false
            );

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
        $this->accountEmail = mb_strtolower(
            trim($this->accountEmail)
        );

        // Tetap string agar "001" tidak berubah menjadi 1 sebelum divalidasi.
        $this->fingerprintSlot = trim(
            $this->fingerprintSlot
        );

        return $this->validate(
            EmployeeRegistrationRules::account(),
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        );
    }

    private function validateDocuments(): bool
    {
        try {
            $this->validate(
                [
                    'profilePhoto' => EmployeeRegistrationRules::document(
                        'pasfoto',
                        true
                    ),

                    'ktpPhoto' => EmployeeRegistrationRules::document(
                        'ktp',
                        true
                    ),

                    'kkPhoto' => EmployeeRegistrationRules::document(
                        'kk',
                        true
                    ),
                ],
                EmployeeRegistrationRules::messages(),
                EmployeeRegistrationRules::attributes()
            );

            // Pastikan metadata selalu mengikuti file yang benar-benar dipilih.
            $this->storeDocumentMetadata(
                'pasfoto',
                $this->profilePhoto
            );

            $this->storeDocumentMetadata(
                'ktp',
                $this->ktpPhoto
            );

            $this->storeDocumentMetadata(
                'kk',
                $this->kkPhoto
            );

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    private function validatingStep(
        int $step,
        callable $validator
    ): array {
        try {
            return $validator();
        } catch (ValidationException $exception) {
            $this->changeStep(
                $step,
                clearErrors: false
            );

            throw $exception;
        }
    }

    private function saveAccountDraftField(
        string $field,
        string $property
    ): void {
        $this->onStep(
            RegistrationSchema::STEP_ACCOUNT,
            function () use ($field, $property): void {
                $this->resetValidation($property);

                $this->persistDraft(
                    fn () => $this->drafts()->saveAccountData([
                        $field => $this->{$property},
                    ])
                );
            }
        );
    }

    private function onStep(
        int $step,
        callable $action
    ): void {
        if ($this->isOnStep($step)) {
            $action();
        }
    }

    private function isOnStep(int $step): bool
    {
        return ! $this->registrationComplete
            && $this->currentStep === $step;
    }

    private function applyStep(
        int $step,
        bool $clearErrors = true
    ): void {
        $this->drafts()->setStep($step);

        $this->currentStep = $step;

        if ($clearErrors) {
            $this->resetValidation();
        }
    }

    private function changeStep(
        int $step,
        bool $clearErrors = true
    ): void {
        $this->persistDraft(
            fn () => $this->applyStep($step, $clearErrors)
        );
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

        $this->addError(
            'draft',
            'Draft gagal diproses. Coba lagi tanpa menutup halaman.'
        );
    }

    private function drafts(): EmployeeRegistrationDraft
    {
        return EmployeeRegistrationDraft::open(
            (int) Auth::id(),
            $this->draftId
        );
    }

    public function render(): View
    {
        $presenter = app(EmployeeRegistrationPresentation::class);

        return view('livewire.admin.karyawan.create', [
            'totalSteps' => RegistrationSchema::totalSteps(),

            'selectedCount' => count($this->documents),

            'progress' => $presenter->progress(
                $this->currentStep,
                $this->registrationComplete
            ),

            'summary' => $presenter->summary(
                $this->form,
                $this->documents,
                $this->accountEmail,
                $this->fingerprintSlot
            ),

            'accountEmailValid' => filter_var(
                $this->accountEmail,
                FILTER_VALIDATE_EMAIL
            ) !== false,

            'fingerprintSlots' => $this->isOnStep(RegistrationSchema::STEP_ACCOUNT)
            ? app(FingerprintSlotAvailability::class)->all()
            : [],

            'profilePhoto' => $this->profilePhoto,
            'ktpPhoto' => $this->ktpPhoto,
            'kkPhoto' => $this->kkPhoto,
        ]);
    }
}