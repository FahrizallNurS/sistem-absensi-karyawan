<?php

namespace App\Livewire\Owner\Admin;

use App\Models\RegistrasiBiometrik;
use App\Models\User;
use App\Services\Owner\CreateAdminAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('owner.layouts.app', ['title' => 'Tambah Admin', 'livewirePage' => true])]
class Create extends Component
{
    use WithFileUploads;

    #[Session] public string $name = '';
    #[Session] public string $gender = '';
    #[Session] public string $phone = '';
    #[Session] public string $address = '';
    #[Session] public string $email = '';
    #[Session] public string $fingerprintSlot = '';

    public int $step = 1;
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
        $this->fingerprintSlot = substr(preg_replace('/\D+/', '', $value) ?? '', 0, 3);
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
            $this->validateOnly($field, [
                $field => ['bail', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            ], [
                $field.'.mimes' => 'Format dokumen harus JPG, JPEG, PNG, atau PDF.',
                $field.'.max' => 'Ukuran dokumen maksimal 2 MB.',
            ]);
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
        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function editStep(int $step): void
    {
        if (in_array($step, [1, 2, 3], true)) $this->step = $step;
    }

    private function validateStep(int $step): void
    {
        if ($step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:100'],
                'gender' => ['required', 'in:Laki-laki,Perempuan'],
                'phone' => ['nullable', 'regex:/^8\d{7,12}$/'],
                'address' => ['nullable', 'string', 'max:255'],
            ], ['phone.regex' => 'Nomor HP harus 8–13 digit dan diawali angka 8.']);
        } elseif ($step === 2) {
            $this->validate([
                'photo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
                'ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
                'kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            ], [
                'photo.required' => 'Pasfoto wajib diunggah.',
                'ktp.required' => 'KTP wajib diunggah.',
                'kk.required' => 'Kartu Keluarga wajib diunggah.',
                'photo.max' => 'Ukuran dokumen maksimal 2 MB.',
                'ktp.max' => 'Ukuran dokumen maksimal 2 MB.',
                'kk.max' => 'Ukuran dokumen maksimal 2 MB.',
            ]);
        } elseif ($step === 3) {
            $this->validate([
                'email' => ['required', 'email', 'max:100', 'unique:users,email'],
                'fingerprintSlot' => ['required', 'regex:/^[0-9]{3}$/', 'numeric', 'between:1,127', function ($attribute, $value, $fail): void {
                    if (RegistrasiBiometrik::query()->where('slot_fingerprint', (int) $value)->exists()) $fail('ID-Slot Fingerprint sudah digunakan karyawan lain.');
                }],
                'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
                'passwordConfirmation' => ['required', 'same:password'],
            ], ['email.unique' => 'Email tersebut sudah digunakan oleh akun lain.', 'passwordConfirmation.same' => 'Konfirmasi password tidak cocok.']);
        }
    }

    public function togglePassword(string $field): void
    {
        if (in_array($field, ['password', 'passwordConfirmation'], true)) {
            $this->visiblePassword = $this->visiblePassword === $field ? '' : $field;
        }
    }

    public function openPreview(string $type): void
    {
        abort_unless(in_array($type, ['photo', 'ktp', 'kk'], true) && $this->{$type}, 404);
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
        if (! preg_match('/^[0-9]{3}$/', $this->fingerprintSlot) || (int) $this->fingerprintSlot < 1 || (int) $this->fingerprintSlot > 127) return null;
        return ! RegistrasiBiometrik::query()->where('slot_fingerprint', (int) $this->fingerprintSlot)->exists();
    }

    public function finalize(CreateAdminAccount $creator): void
    {
        $this->validateStep(1);
        $this->validateStep(2);
        $this->validateStep(3);
        $this->result = $creator->create([
            'name' => $this->name, 'gender' => $this->gender, 'phone' => $this->phone,
            'address' => $this->address, 'email' => $this->email,
            'fingerprint_slot' => $this->fingerprintSlot, 'password' => $this->password,
            'password_confirmation' => $this->passwordConfirmation,
        ], ['photo' => $this->photo, 'ktp' => $this->ktp, 'kk' => $this->kk]);
        $this->success = true;
        $this->reset(['password', 'passwordConfirmation']);
        $this->name = '';
        $this->gender = '';
        $this->phone = '';
        $this->address = '';
        $this->email = '';
        $this->fingerprintSlot = '';
    }

    public function createAnother(): void
    {
        $this->name = '';
        $this->gender = '';
        $this->phone = '';
        $this->address = '';
        $this->email = '';
        $this->fingerprintSlot = '';
        $this->password = '';
        $this->passwordConfirmation = '';
        $this->photo = null;
        $this->ktp = null;
        $this->kk = null;
        $this->previewType = null;
        $this->visiblePassword = '';
        $this->result = [];
        $this->success = false;
        $this->step = 1;
    }

    public function render(): View
    {
        return view('livewire.owner.admin.create');
    }
}
