<?php

namespace App\Livewire\Owner\Admin;

use App\Models\User;
use App\Services\Owner\CreateAdminAccount;
use App\Support\Employees\AdminRegistrationRules;
use App\Support\Employees\FingerprintSlotAvailability;
use App\Support\Employees\RegistrationSchema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('owner.layouts.app', ['title' => 'Tambah Admin', 'livewirePage' => true])]
class Create extends Component
{
    use WithFileUploads;

    private const PROFILE_FIELDS = ['name', 'gender', 'phone', 'address', 'email', 'fingerprintSlot'];

    private const SECRET_FIELDS = ['password', 'passwordConfirmation'];

    private const DOCUMENT_FIELDS = ['photo', 'ktp', 'kk'];

    #[Session] public string $name = '';
    #[Session] public string $gender = '';
    #[Session] public string $phone = '';
    #[Session] public string $address = '';
    #[Session] public string $email = '';
    #[Session] public string $fingerprintSlot = '';

    public int $step = RegistrationSchema::STEP_BIODATA;
    public string $password = '';
    public string $passwordConfirmation = '';
    public mixed $photo = null;
    public mixed $ktp = null;
    public mixed $kk = null;
    public ?string $previewType = null;
    public string $visiblePassword = '';
    public bool $success = false;
    public array $result = [];

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canAccessOwnerPanel(), 403);
    }

    public function updatedPhone(string $value): void
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '62')) $digits = substr($digits, 2);
        $digits = ltrim($digits, '0');
        $this->phone = substr($digits, 0, 13);
    }

    public function updatedFingerprintSlot(string $value): void
    {
        $this->fingerprintSlot = substr(preg_replace('/\D+/', '', $value) ?? '', 0, RegistrationSchema::SLOT_DIGITS);
    }

    public function selectFingerprintSlot(int $slot): void
    {
        if (
            $this->step !== RegistrationSchema::STEP_ACCOUNT
            || ! app(FingerprintSlotAvailability::class)->isAvailable($slot)
        ) {
            return;
        }

        $this->fingerprintSlot = RegistrationSchema::formatSlot($slot);
        $this->resetValidation('fingerprintSlot');
    }

    public function updatedPhoto(): void
    {
        $this->validateDocumentUpload('photo');
    }

    public function updatedKtp(): void
    {
        $this->validateDocumentUpload('ktp');
    }

    public function updatedKk(): void
    {
        $this->validateDocumentUpload('kk');
    }

    private function validateDocumentUpload(string $field): void
    {
        try {
            $this->validateOnly(
                $field,
                AdminRegistrationRules::only([$field]),
                AdminRegistrationRules::messages(),
                AdminRegistrationRules::attributes(),
            );
        } catch (ValidationException $exception) {
            $messages = $exception->validator->errors()->get($field);
            $this->{$field} = null;
            $this->resetValidation($field);

            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->step = min(RegistrationSchema::STEP_REVIEW, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(RegistrationSchema::STEP_BIODATA, $this->step - 1);
    }

    public function editStep(int $step): void
    {
        if ($step >= RegistrationSchema::STEP_BIODATA && $step <= RegistrationSchema::STEP_ACCOUNT) {
            $this->step = $step;
        }
    }

    private function validateStep(int $step): void
    {
        $rules = AdminRegistrationRules::forStep($step);

        if ($rules === []) {
            return;
        }

        $this->validate($rules, AdminRegistrationRules::messages(), AdminRegistrationRules::attributes());
    }

    public function togglePassword(string $field): void
    {
        if (in_array($field, self::SECRET_FIELDS, true)) {
            $this->visiblePassword = $this->visiblePassword === $field ? '' : $field;
        }
    }

    public function openPreview(string $type): void
    {
        abort_unless(in_array($type, self::DOCUMENT_FIELDS, true) && $this->{$type}, 404);
        $this->previewType = $type;
    }

    public function closePreview(): void
    {
        $this->previewType = null;
    }

    #[Computed]
    public function progress(): array
    {
        $steps = [
            1 => ['title' => 'Biodata', 'subtitle' => 'Data Pribadi'],
            2 => ['title' => 'Dokumen Pendukung', 'subtitle' => 'Dokumen'],
            3 => ['title' => 'Pembuatan Akun', 'subtitle' => 'Kredensial'],
            4 => ['title' => 'Review', 'subtitle' => 'Konfirmasi'],
        ];

        return [
            'width' => (($this->step - 1) / 3) * 100,
            'steps' => collect($steps)->map(function (array $step, int $number): array {
                $active = $number === $this->step;
                $done = $number < $this->step;

                return [
                    'title' => $step['title'],
                    'status' => $done ? 'Selesai' : ($active ? 'Sedang Aktif' : $step['subtitle']),
                    'number' => $number,
                    'active' => $active,
                    'done' => $done,
                ];
            })->values()->all(),
        ];
    }

    /** Definisi tampilan dokumen; format dan batas ukuran mengikuti RegistrationSchema. */
    #[Computed]
    public function documentTypes(): array
    {
        return [
            'photo' => $this->documentType('pasfoto', 'Pasfoto Admin', 'Pasfoto resmi Admin'),
            'ktp' => $this->documentType('ktp', 'Kartu Tanda Penduduk (KTP)', 'Dokumen identitas'),
            'kk' => $this->documentType('kk', 'Kartu Keluarga (KK)', 'Dokumen keluarga'),
        ];
    }

    private function documentType(string $schemaKey, string $label, string $hint): array
    {
        $definition = RegistrationSchema::document($schemaKey);

        return [
            'label' => $label,
            'hint' => $hint,
            'formats' => strtoupper(implode(', ', $definition['extensions'])),
            'limit' => ($definition['max_kb'] / 1024).' MB',
            'limit_kb' => $definition['max_kb'],
            'accept' => '.'.implode(',.', $definition['extensions']),
        ];
    }

    #[Computed]
    public function previewUrl(): ?string
    {
        if ($this->previewType === null || ! $this->{$this->previewType}) return null;
        $file = $this->{$this->previewType};
        if (strtolower($file->getClientOriginalExtension()) === 'pdf') {
            return 'data:application/pdf;base64,'.base64_encode(file_get_contents($file->getRealPath()));
        }
        return $file->temporaryUrl();
    }

    #[Computed]
    public function strength(): string
    {
        if ($this->password === '') return 'Belum diisi';
        if (mb_strlen($this->password) < 8 || ! preg_match('/[A-Za-z]/', $this->password) || ! preg_match('/\d/', $this->password)) return 'Lemah';
        $classes = (int) preg_match('/[a-z]/', $this->password) + (int) preg_match('/[A-Z]/', $this->password) + (int) preg_match('/\d/', $this->password) + (int) preg_match('/[^A-Za-z0-9]/', $this->password);
        if (mb_strlen($this->password) >= 12 && $classes >= 3) return 'Kuat';
        if (mb_strlen($this->password) >= 8 && $classes >= 3) return 'Baik';
        return 'Sedang';
    }

    #[Computed]
    public function slotAvailable(): ?bool
    {
        $slot = (int) $this->fingerprintSlot;

        if (
            ! preg_match('/^[0-9]{'.RegistrationSchema::SLOT_DIGITS.'}$/', $this->fingerprintSlot)
            || $slot < RegistrationSchema::SLOT_MIN
            || $slot > RegistrationSchema::SLOT_MAX
        ) {
            return null;
        }

        return app(FingerprintSlotAvailability::class)->isAvailable($slot);
    }

    public function finalize(CreateAdminAccount $creator): void
    {
        foreach ([RegistrationSchema::STEP_BIODATA, RegistrationSchema::STEP_DOCUMENTS, RegistrationSchema::STEP_ACCOUNT] as $step) {
            $this->validateStep($step);
        }

        $this->result = $creator->create($this->accountInput(), $this->documentInput());
        $this->success = true;
        $this->reset([...self::PROFILE_FIELDS, ...self::SECRET_FIELDS]);
    }

    public function createAnother(): void
    {
        $this->reset([
            ...self::PROFILE_FIELDS,
            ...self::SECRET_FIELDS,
            ...self::DOCUMENT_FIELDS,
            'previewType',
            'visiblePassword',
            'result',
            'success',
            'step',
        ]);
    }

    /** @return array<string, string> */
    private function accountInput(): array
    {
        return $this->only([...self::PROFILE_FIELDS, ...self::SECRET_FIELDS]);
    }

    /** @return array<string, mixed> */
    private function documentInput(): array
    {
        return $this->only(self::DOCUMENT_FIELDS);
    }

    public function render(): View
    {
        return view('livewire.owner.admin.create', [
            'fingerprintSlots' => $this->step === RegistrationSchema::STEP_ACCOUNT
                ? app(FingerprintSlotAvailability::class)->all()
                : [],
        ]);
    }
}
