<?php

namespace App\Livewire\Admin\Karyawan;

use App\Support\Drafts\EmployeeRegistrationDraft;
use App\Support\Mock\EmployeeData;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Tambah Karyawan | Presensi Pintar',
])]
class Create extends Component
{
    private const ENROLLMENT_STEPS = [
        'first_touch' => 'lift_finger',
        'lift_finger' => 'second_touch',
        'second_touch' => 'finalizing',
        'finalizing' => 'completed',
    ];

    private const FAILURE_MESSAGES = [
        'scan_failed' => 'Pembacaan sidik jari gagal. '
            . 'Ulangi proses menggunakan jari yang sama.',

        'mismatch' => 'Kedua pembacaan tidak cocok. '
            . 'Silakan ulangi enrollment dari awal.',

        'offline' => 'Simulasi perangkat terputus. '
            . 'Proses enrollment dapat dicoba kembali.',

        'finalization_failed' => 'Simulasi finalisasi gagal. '
            . 'Data draft sebelumnya tetap tersimpan.',
    ];

    #[Locked]
    public string $draftId;

    #[Locked]
    public bool $draftReady = false;

    #[Locked]
    public int $currentStep = 1;

    #[Locked]
    public array $documents = [];

    #[Locked]
    public string $enrollmentPhase = 'ready';

    #[Locked]
    public ?string $enrollmentError = null;

    public string $saveState = 'loading';

    public array $form = [
        'name' => '',
        'gender' => '',
        'phone' => '',
        'position' => '',
        'address' => '',
    ];

    public string $accountEmail = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    // --------------------------------------------------
    // Inisialisasi dan pemulihan draft
    // --------------------------------------------------

    public function mount(): void
    {
        $this->draftId = (string) Str::uuid();
    }

    public function resumeDraft(?string $previousId = null): string
    {
        $drafts = app(EmployeeRegistrationDraft::class);

        if ($previousId && Str::isUuid($previousId)) {
            $this->draftId = $previousId;
        }

        $draft = $drafts->find($this->draftId);

        if ($draft) {
            $this->form = array_replace(
                $this->form,
                array_intersect_key(
                    $draft['fields'] ?? [],
                    array_flip(EmployeeRegistrationDraft::BIODATA_FIELDS)
                )
            );

            $this->documents = array_intersect_key(
                $draft['documents'] ?? [],
                array_flip(EmployeeRegistrationDraft::DOCUMENT_KEYS)
            );

            $this->accountEmail = (string) (
                $draft['account']['email'] ?? ''
            );

            $this->currentStep = max(
                1,
                min(4, (int) ($draft['step'] ?? 1))
            );
        } else {
            $drafts->save($this->draftId, $this->form);
        }

        $this->clearCredentials();
        $this->resetEnrollmentSimulation();

        $this->draftReady = true;
        $this->saveState = 'saved';

        return $this->draftId;
    }

    // --------------------------------------------------
    // Step 1: Biodata
    // --------------------------------------------------

    public function updatedForm(
        mixed $value,
        ?string $key = null
    ): void {
        if (
            ! $this->draftReady ||
            ! in_array($key, EmployeeRegistrationDraft::BIODATA_FIELDS, true)
        ) {
            return;
        }

        $this->resetValidation('form.' . $key);

        try {
            app(EmployeeRegistrationDraft::class)
                ->updateField($this->draftId, $key, $value);

            $this->saveState = 'saved';
            $this->resetValidation('draft');
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    public function continueToDocuments(): void
    {
        if (! $this->isOnStep(1)) {
            return;
        }

        $validated = $this->validate([
            'form.name' => 'required|string|min:2|max:150',
            'form.gender' => 'required|in:Laki-laki,Perempuan',
            'form.phone' => [
                'required',
                'regex:/^8[0-9]{8,12}$/',
            ],
            'form.position' => 'required|string|max:150',
            'form.address' => 'required|string|min:5|max:500',
        ], [
            'required' => ':attribute wajib diisi.',
            'form.phone.regex' =>
                'Masukkan nomor WhatsApp tanpa 0 atau +62.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor WhatsApp',
            'form.position' => 'Jabatan',
            'form.address' => 'Alamat lengkap',
        ]);

        try {
            $drafts = app(EmployeeRegistrationDraft::class);

            $drafts->save($this->draftId, $validated['form']);
            $this->changeStep(2);
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    public function backToBiodata(): void
    {
        if ($this->isOnStep(2)) {
            $this->changeStep(1);
        }
    }

    // --------------------------------------------------
    // Step 2: Dokumen simulasi
    // --------------------------------------------------

    public function selectDocument(
        string $type,
        string $filename,
        int $size
    ): void {
        if (
            ! $this->isOnStep(2) ||
            ! in_array(
                $type,
                EmployeeRegistrationDraft::DOCUMENT_KEYS,
                true
            )
        ) {
            return;
        }

        $errorKey = 'documents.' . $type;
        $this->resetValidation($errorKey);

        $filename = basename(
            str_replace('\\', '/', trim($filename))
        );

        $extension = strtolower(
            pathinfo($filename, PATHINFO_EXTENSION)
        );

        if (
            $filename === '' ||
            mb_strlen($filename) > 255 ||
            ! in_array($extension, ['jpg', 'jpeg', 'png'], true)
        ) {
            $this->addError(
                $errorKey,
                'Gunakan file simulasi JPG atau PNG.'
            );

            return;
        }

        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            $this->addError(
                $errorKey,
                'Ukuran file maksimal 2 MB.'
            );

            return;
        }

        try {
            app(EmployeeRegistrationDraft::class)
                ->saveDocumentSelection(
                    $this->draftId,
                    $type,
                    $filename,
                    $size
                );

            $this->documents[$type] = [
                'name' => $filename,
                'size_bytes' => $size,
                'simulated' => true,
            ];

            $this->saveState = 'saved';
            $this->resetValidation('draft');
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    public function continueToAccount(): void
    {
        if (! $this->isOnStep(2)) {
            return;
        }

        $this->resetValidation();

        foreach (EmployeeRegistrationDraft::DOCUMENT_KEYS as $type) {
            if (
                empty($this->documents[$type]) ||
                ($this->documents[$type]['simulated'] ?? false) !== true
            ) {
                $this->addError(
                    'documents.' . $type,
                    'Dokumen ini wajib dipilih.'
                );
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $this->changeStep(3);
    }

    public function backToDocuments(): void
    {
        if ($this->isOnStep(3)) {
            $this->clearCredentials();
            $this->changeStep(2);
        }
    }

    // --------------------------------------------------
    // Step 3: Pembuatan akun
    // --------------------------------------------------

    public function updatedAccountEmail(): void
    {
        if (! $this->isOnStep(3)) {
            return;
        }

        $this->resetValidation('accountEmail');

        try {
            app(EmployeeRegistrationDraft::class)
                ->saveAccountEmail(
                    $this->draftId,
                    $this->accountEmail
                );

            $this->saveState = 'saved';
            $this->resetValidation('draft');
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    public function continueToFingerprint(): void
    {
        if (! $this->isOnStep(3)) {
            return;
        }

        $validated = $this->validate([
            'accountEmail' => [
                'required',
                'email:rfc',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
                Password::min(8)->letters()->numbers(),
            ],
            'passwordConfirmation' => [
                'required',
                'same:password',
            ],
        ], [
            'accountEmail.required' =>
                'Email karyawan wajib diisi.',
            'accountEmail.email' =>
                'Format email tidak valid.',
            'password.required' =>
                'Password wajib diisi.',
            'passwordConfirmation.required' =>
                'Konfirmasi password wajib diisi.',
            'passwordConfirmation.same' =>
                'Konfirmasi password tidak cocok.',
        ]);

        $email = mb_strtolower(
            trim($validated['accountEmail'])
        );

        if (EmployeeData::emailExists($email)) {
            $this->addError('accountEmail', 'Email sudah digunakan karyawan lain.');

            return;
        }

        try {
            $drafts = app(EmployeeRegistrationDraft::class);

            $drafts->saveAccountEmail(
                $this->draftId,
                $email
            );

            $this->accountEmail = $email;
            $this->clearCredentials();
            $this->resetEnrollmentSimulation();

            $this->changeStep(4);
        } catch (Throwable $exception) {
            $this->handleSaveError($exception);
        }
    }

    public function backToAccount(): void
    {
        if ($this->isOnStep(4) &&
            $this->enrollmentPhase !== 'completed') {
            $this->editRegistrationStep(3);
        }
    }

    // --------------------------------------------------
    // Step 4: Simulasi enrollment fingerprint
    // --------------------------------------------------

    public function startEnrollment(): void
    {
        if (
            ! $this->isOnStep(4) ||
            $this->enrollmentPhase !== 'ready'
        ) {
            return;
        }

        $this->enrollmentPhase = 'first_touch';
        $this->enrollmentError = null;
    }

    public function advanceEnrollment(): void
    {
        if (! $this->isOnStep(4)) {
            return;
        }

        $next = self::ENROLLMENT_STEPS[
            $this->enrollmentPhase
        ] ?? null;

        if ($next === null) {
            return;
        }

        // Ini hanya perpindahan state simulasi.
        // Tidak mengirim perintah ke ESP32.
        $this->enrollmentPhase = $next;
        $this->enrollmentError = null;
    }

    public function simulateEnrollmentFailure(
        string $reason
    ): void {
        if (! $this->isOnStep(4)) {
            return;
        }

        $allowed = match ($this->enrollmentPhase) {
            'first_touch' => ['scan_failed', 'offline'],
            'lift_finger' => ['offline'],
            'second_touch' => [
                'scan_failed', 'mismatch', 'offline',
            ],
            'finalizing' => [
                'finalization_failed', 'offline',
            ],
            default => [],
        };

        if (! in_array($reason, $allowed, true)) {
            return;
        }

        $this->enrollmentError = self::FAILURE_MESSAGES[$reason];
        $this->enrollmentPhase = 'failed';
    }

    public function retryEnrollment(): void
    {
        if (
            $this->isOnStep(4) &&
            $this->enrollmentPhase === 'failed'
        ) {
            $this->resetEnrollmentSimulation();
        }
    }

    public function editRegistrationStep(int $step): void
    {
        if (
            ! $this->isOnStep(4) ||
            $this->enrollmentPhase === 'completed' ||
            ! in_array($step, [1, 2, 3], true)
        ) {
            return;
        }

        // Mengedit data membatalkan simulasi scan berjalan.
        // Biodata, dokumen, dan email tetap tersimpan.
        $this->changeStep($step);

        if ($this->currentStep === $step) {
            $this->clearCredentials();
            $this->resetEnrollmentSimulation();
        }
    }

    private function resetEnrollmentSimulation(): void
    {
        $this->enrollmentPhase = 'ready';
        $this->enrollmentError = null;
    }

    // --------------------------------------------------
    // Helpers
    // --------------------------------------------------

    private function isOnStep(int $step): bool
    {
        return $this->draftReady &&
            $this->currentStep === $step;
    }

    private function clearCredentials(): void
    {
        $this->password = '';
        $this->passwordConfirmation = '';
    }

    private function changeStep(int $step): void
    {
        try {
            app(EmployeeRegistrationDraft::class)
                ->setStep($this->draftId, $step);

            $this->currentStep = $step;
            $this->saveState = 'saved';
            $this->resetValidation();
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
            'Draft gagal disimpan. Coba lagi tanpa '
            . 'menutup halaman.'
        );
    }

    public function render(): View
    {
        return view('livewire.admin.karyawan.create', [
            'selectedCount' => count(
                array_intersect_key(
                    $this->documents,
                    array_flip(EmployeeRegistrationDraft::DOCUMENT_KEYS)
                )
            ),
        ]);
    }
}
