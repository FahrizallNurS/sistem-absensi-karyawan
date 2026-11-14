<?php

namespace App\Livewire\Admin\Karyawan;

use App\Models\User;
use App\Actions\Biometric\ReleaseFingerprintSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin', [
    'title' => 'Detail Karyawan | Presensi Pintar',
])]
class Show extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $employeeId;

    #[Locked]
    public string $backUrl;

    public bool $isEditing = false;

    public array $form = [];

    public $pasfotoFile = null;

    public $ktpFile = null;

    public $kkFile = null;

    public ?string $notice = null;

    public function mount(string $employee): void
    {
        abort_unless(ctype_digit($employee), 404);

        $this->employeeId = (int) $employee;

        abort_if(
            ! User::where('id', $this->employeeId)->where('role', 'karyawan')->exists(),
            404
        );

        $this->backUrl = $this->buildBackUrl();

        $this->loadForm();
    }

    private function loadForm(): void
    {
        $user = User::with('karyawan')->findOrFail($this->employeeId);

        $phone = $user->no_hp ?? '';
        if (str_starts_with($phone, '+62')) {
            $phone = substr($phone, 3);
        }

        $this->form = [
            'name' => $user->nama,
            'address' => $user->alamat ?? '',
            'gender' => $user->karyawan?->jk_karyawan === 'L' ? 'Laki-laki' : ($user->karyawan?->jk_karyawan === 'P' ? 'Perempuan' : ''),
            'phone' => $phone,
            'position' => $user->karyawan?->jabatan ?? '',
            'email' => $user->email,
        ];

        $this->pasfotoFile = null;
        $this->ktpFile = null;
        $this->kkFile = null;

        $this->resetValidation();
    }

    public function startEditing(): void
    {
        $this->loadForm();

        $this->notice = null;
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->clearFiles();
        $this->loadForm();

        $this->notice = null;
        $this->isEditing = false;
    }

    private function clearFiles(): void
    {
        if ($this->pasfotoFile) {
            $this->pasfotoFile->delete();
        }
        if ($this->ktpFile) {
            $this->ktpFile->delete();
        }
        if ($this->kkFile) {
            $this->kkFile->delete();
        }
    }

    public function saveChanges(): void
    {
        if (! $this->isEditing) {
            return;
        }

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'min:2', 'max:150'],
            'form.address' => ['nullable', 'string', 'max:500'],
            'form.gender' => ['required', 'in:Laki-laki,Perempuan'],
            'form.phone' => ['nullable', 'string', 'min:8', 'max:25'],
            'form.position' => ['required', 'string', 'max:150'],
            'form.email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->employeeId),
            ],
            'pasfotoFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'ktpFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'kkFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'min' => ':attribute terlalu pendek.',
            'max' => ':attribute terlalu panjang.',
            'in' => ':attribute tidak valid.',
            'file' => ':attribute harus berupa file.',
            'mimes' => ':attribute harus format JPG, JPEG, PNG, atau PDF.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.address' => 'Alamat',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor HP',
            'form.position' => 'Jabatan',
            'form.email' => 'Email login',
            'pasfotoFile' => 'Pasfoto',
            'ktpFile' => 'Foto KTP',
            'kkFile' => 'Kartu Keluarga',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::with('karyawan')->findOrFail($this->employeeId);

            $user->nama = trim($validated['form']['name']);
            $user->email = mb_strtolower(trim($validated['form']['email']));

            $phone = trim($validated['form']['phone'] ?? '');
            $user->no_hp = $phone === '' ? null : '+62'.$phone;

            $address = trim($validated['form']['address'] ?? '');
            $user->alamat = $address === '' ? null : $address;

            $user->save();

            $karyawan = $user->karyawan;
            if ($karyawan) {
                $karyawan->jabatan = trim($validated['form']['position']);
                $karyawan->jk_karyawan = $validated['form']['gender'] === 'Laki-laki' ? 'L' : 'P';

                if ($this->pasfotoFile) {
                    $oldPath = $karyawan->pas_foto_path;
                    $newPath = $this->pasfotoFile->store('employee-profile-photos', 'public');
                    $karyawan->pas_foto_path = $newPath;
                    if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }

                if ($this->ktpFile) {
                    $oldPath = $karyawan->ktp_path;
                    $newPath = $this->ktpFile->store('employee-ktp', 'public');
                    $karyawan->ktp_path = $newPath;
                    if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }

                if ($this->kkFile) {
                    $oldPath = $karyawan->kk_path;
                    $newPath = $this->kkFile->store('employee-kk', 'public');
                    $karyawan->kk_path = $newPath;
                    if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }

                $karyawan->save();
            }
        });

        $this->clearFiles();
        $this->loadForm();

        $this->isEditing = false;

        $this->notice = 'Perubahan data karyawan berhasil disimpan ke database.';
    }

    public function resetPassword(): void
    {
        $user = User::findOrFail($this->employeeId);
        $user->password = Hash::make('crog2026');
        $user->save();

        $this->notice = 'Password akun '.$user->nama.' berhasil direset menjadi default "crog2026".';
    }

    public function toggleActiveStatus(): void
    {
        $user = User::findOrFail($this->employeeId);
        $user->is_active = ! $user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->notice = 'Akun karyawan berhasil '.$statusText.'.';
    }

    public function deleteEmployee(): void
    {
        DB::transaction(function () {
            $user = User::with('karyawan')->findOrFail($this->employeeId);

            if ($user->karyawan) {
                $karyawan = $user->karyawan;

                if ($karyawan->pas_foto_path && Storage::disk('public')->exists($karyawan->pas_foto_path)) {
                    Storage::disk('public')->delete($karyawan->pas_foto_path);
                }

                if ($karyawan->ktp_path && Storage::disk('public')->exists($karyawan->ktp_path)) {
                    Storage::disk('public')->delete($karyawan->ktp_path);
                }

                if ($karyawan->kk_path && Storage::disk('public')->exists($karyawan->kk_path)) {
                    Storage::disk('public')->delete($karyawan->kk_path);
                }

                app(ReleaseFingerprintSlot::class)->handle($karyawan);   // ← BARIS BARU

                $karyawan->delete();
            }

            $user->delete();
        });

        session()->flash('notice', 'Data karyawan berhasil dihapus.');
        $this->redirect($this->backUrl, navigate: true);
    }

    private function buildBackUrl(): string
    {
        $search = request()->query('search', '');
        $status = request()->query('status', 'semua');
        $page = request()->query('page', 1);

        $search = is_string($search)
            ? mb_substr(trim($search), 0, 120)
            : '';

        $status = is_string($status)
            && in_array(
                $status,
                ['semua', 'aktif', 'nonaktif'],
                true
            )
            ? $status
            : 'semua';

        $page = filter_var(
            $page,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) ?: 1;

        return route('admin.karyawan.index', [
            'search' => $search,
            'status' => $status,
            'page' => $page,
        ]);
    }

    public function render(): View
    {
        $user = User::with('karyawan')->findOrFail($this->employeeId);

        $pasfotoPath = $user->karyawan?->pas_foto_path;
        $ktpPath = $user->karyawan?->ktp_path;
        $kkPath = $user->karyawan?->kk_path;
        $profilePhotoPath = $user->profil_foto_path;
        $profilePhotoUrl = $profilePhotoPath 
            ? asset('storage/' . $profilePhotoPath) 
            : null;

        $employee = [
            'id' => $user->id,
            'name' => $user->nama,
            'email' => $user->email,
            'role' => 'Karyawan',
            'status' => $user->is_active ? 'aktif' : 'nonaktif',
            'phone' => $user->no_hp ?? '-',
            'address' => $user->alamat ?? '-',
            'position' => $user->karyawan?->jabatan ?? '-',
            'gender' => $user->karyawan?->jk_karyawan === 'L' ? 'Laki-laki' : ($user->karyawan?->jk_karyawan === 'P' ? 'Perempuan' : '-'),
            'employee_code' => $user->karyawan?->employee_code ?? '-',
            'profile_photo_url' => $profilePhotoUrl,
            'documents' => [
                'pasfoto' => (bool) $pasfotoPath,
                'ktp' => (bool) $ktpPath,
                'kk' => (bool) $kkPath,
            ],
            'document_paths' => [
                'pasfoto' => $pasfotoPath,
                'ktp' => $ktpPath,
                'kk' => $kkPath,
            ],
            'document_names' => [
                'pasfoto' => $pasfotoPath ? basename($pasfotoPath) : null,
                'ktp' => $ktpPath ? basename($ktpPath) : null,
                'kk' => $kkPath ? basename($kkPath) : null,
            ],
        ];

        return view('livewire.admin.karyawan.show', [
            'employee' => $employee,
            'backUrl' => $this->backUrl,
        ]);
    }
}
