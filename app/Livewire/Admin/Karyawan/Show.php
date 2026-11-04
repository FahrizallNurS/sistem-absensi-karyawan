<?php

namespace App\Livewire\Admin\Karyawan;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Detail Karyawan | Presensi Pintar',
])]
class Show extends Component
{
    #[Locked]
    public int $employeeId;

    #[Locked]
    public string $backUrl;

    public bool $isEditing = false;

    public array $form = [];

    public array $replacementNames = [];

    public ?string $notice = null;

    public function mount(string $employee): void
    {
        abort_unless(ctype_digit($employee), 404);

        $this->employeeId = (int) $employee;

        abort_if(
            !User::where('id', $this->employeeId)->where('role', 'karyawan')->exists(),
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

        $this->replacementNames = [];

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
        $this->loadForm();

        $this->notice = null;
        $this->isEditing = false;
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
                Rule::unique('users', 'email')->ignore($this->employeeId)
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'min' => ':attribute terlalu pendek.',
            'max' => ':attribute terlalu panjang.',
            'in' => ':attribute tidak valid.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.address' => 'Alamat',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor HP',
            'form.position' => 'Jabatan',
            'form.email' => 'Email login',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::findOrFail($this->employeeId);
            $user->nama = trim($validated['form']['name']);
            $user->email = mb_strtolower(trim($validated['form']['email']));
            
            $phone = trim($validated['form']['phone'] ?? '');
            $user->no_hp = $phone === '' ? null : '+62' . $phone;
            
            $address = trim($validated['form']['address'] ?? '');
            $user->alamat = $address === '' ? null : $address;
            
            $user->save();

            $karyawan = $user->karyawan;
            if ($karyawan) {
                $karyawan->jabatan = trim($validated['form']['position']);
                $karyawan->jk_karyawan = $validated['form']['gender'] === 'Laki-laki' ? 'L' : 'P';
                $karyawan->save();
            }
        });

        $this->loadForm();

        $this->isEditing = false;

        $this->notice = 'Perubahan data karyawan berhasil disimpan ke database.';
    }

    /**
     * Reset password ke default "crog2026" menggunakan Hash::make secara eksplisit
     */
    public function resetPassword(): void
    {
        $user = User::findOrFail($this->employeeId);
        $user->password = Hash::make('crog2026');
        $user->save();

        $this->notice = 'Password akun ' . $user->nama . ' berhasil direset menjadi default "crog2026".';
    }

    /**
     * Toggle status aktif / nonaktif akun karyawan
     */
    public function toggleActiveStatus(): void
    {
        $user = User::findOrFail($this->employeeId);
        $user->is_active = ! $user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->notice = 'Akun karyawan berhasil ' . $statusText . '.';
    }

    /**
     * Hapus karyawan menggunakan Soft Delete (User & Karyawan)
     */
    public function deleteEmployee(): void
    {
        DB::transaction(function () {
            $user = User::with('karyawan')->findOrFail($this->employeeId);

            if ($user->karyawan) {
                $user->karyawan->delete();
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

        $pasfotoPath = $user->profil_foto_path ?? $user->karyawan?->pas_foto_path;
        $ktpPath = $user->karyawan?->ktp_path;
        $kkPath = $user->karyawan?->kk_path;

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
            'employee_code' => $user->karyawan ? 'EMP-' . str_pad($user->karyawan->id, 4, '0', STR_PAD_LEFT) : $user->id,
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