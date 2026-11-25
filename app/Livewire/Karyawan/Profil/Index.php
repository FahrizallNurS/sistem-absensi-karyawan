<?php

namespace App\Livewire\Karyawan\Profil;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.karyawan', [
    'title' => 'Profil Saya | Presensi Pintar',
])]
class Index extends Component
{
    use WithFileUploads;

    public bool $isEditing = false;

    public bool $isPasswordEditing = false;

    public ?TemporaryUploadedFile $photo = null;

    /** @var array{name: string, gender: string, phone: string, address: string} */
    public array $form = [];

    /** @var array{current: string, new: string, confirmation: string} */
    public array $passwordForm = [
        'current' => '',
        'new' => '',
        'confirmation' => '',
    ];

    public ?string $notice = null;

    public function mount(): void
    {
        $this->resetProfileForm();
    }

    public function updatedPhoto(): void
    {
        $this->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $oldPath = $user->profil_foto_path;

        $newPath = $this->photo->store('profile-photos', 'public');

        $user->profil_foto_path = $newPath;
        $user->save();

        if (filled($oldPath) && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->reset('photo');
        session()->flash('karyawan_profile_notice', 'Foto profil berhasil diperbarui.');
        $this->redirectRoute('karyawan.profil.index');
    }

    public function removePhoto(): void
    {
        $user = Auth::user();
        $oldPath = $user->profil_foto_path;

        if (blank($oldPath)) {
            return;
        }

        $user->profil_foto_path = null;
        $user->save();

        if (Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->reset('photo');
        session()->flash('karyawan_profile_notice', 'Foto profil berhasil dihapus.');
        $this->redirectRoute('karyawan.profil.index');
    }

    public function startEditing(): void
    {
        if ($this->isPasswordEditing) {
            return;
        }

        $this->resetProfileForm();
        $this->notice = null;
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->resetProfileForm();
        $this->isEditing = false;
        $this->notice = null;
    }

    public function saveProfile(): void
    {
        if (! $this->isEditing || $this->isPasswordEditing) {
            return;
        }

        $data = $this->validate([
            'form.name' => ['required', 'string', 'min:2', 'max:150'],
            'form.gender' => ['required', 'in:Laki-laki,Perempuan'],
            'form.phone' => ['required', 'string', 'min:8', 'max:25', 'regex:/^[0-9+() .-]+$/'],
            'form.address' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor HP',
            'form.address' => 'Alamat',
        ])['form'];

        $user = Auth::user();
        $user->nama = trim($data['name']);
        $user->no_hp = trim($data['phone']);
        $user->alamat = trim($data['address']);
        $user->save();

        $employee = $user->karyawan;
        if ($employee !== null) {
            $employee->jk_karyawan = $data['gender'] === 'Laki-laki' ? 'L' : 'P';
            $employee->save();
        }

        session()->flash('karyawan_profile_notice', 'Biodata berhasil disimpan.');
        $this->redirectRoute('karyawan.profil.index');
    }

    public function startPasswordEditing(): void
    {
        if ($this->isEditing) {
            return;
        }

        $this->resetPasswordForm();
        $this->notice = null;
        $this->isPasswordEditing = true;
    }

    public function cancelPasswordEditing(): void
    {
        $this->isPasswordEditing = false;
        $this->resetPasswordForm();
        $this->notice = null;
    }

    public function savePassword(): void
    {
        if (! $this->isPasswordEditing || $this->isEditing) {
            return;
        }

        $validated = $this->validate([
            'passwordForm.current' => ['required', 'string', 'current_password'],
            'passwordForm.new' => [
                'required', 'string', 'min:8', 'max:128',
                'different:passwordForm.current',
            ],
            'passwordForm.confirmation' => ['required', 'same:passwordForm.new'],
        ], [
            'required' => ':attribute wajib diisi.',
            'same' => 'Konfirmasi password baru tidak cocok.',
            'different' => 'Password baru harus berbeda dari password lama.',
            'min' => ':attribute minimal :min karakter.',
            'current_password' => 'Password lama tidak cocok.',
        ], [
            'passwordForm.current' => 'Password lama',
            'passwordForm.new' => 'Password baru',
            'passwordForm.confirmation' => 'Konfirmasi password baru',
        ]);

        $user = Auth::user();
        $user->password = Hash::make($validated['passwordForm']['new']);
        $user->save();

        $this->isPasswordEditing = false;
        $this->resetPasswordForm();
        $this->notice = 'Password berhasil diperbarui.';
    }

    public function render(): View
    {
        $user = Auth::user();
        $words = preg_split('/\s+/u', trim($user->nama)) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            if ($word !== '') {
                $initials .= mb_substr($word, 0, 1);
            }
        }

        return view('livewire.karyawan.profil.index', [
            'profile' => [
                'name' => $user->nama,
                'email' => $user->email,
                'position' => $user->karyawan?->jabatan ?? 'Karyawan',
                'gender' => match ($user->karyawan?->jk_karyawan) {
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                    default => '-',
                },
                'phone' => $user->no_hp ?: '-',
                'address' => $user->alamat ?: '-',
                'profile_photo_url' => $user->profile_photo_url,
            ],
            'identity' => [
                'initials' => mb_strtoupper($initials ?: 'K'),
                'profile_photo_url' => $user->profile_photo_url,
            ],
        ]);
    }

    private function resetProfileForm(): void
    {
        $user = Auth::user();

        $this->form = [
            'name' => $user->nama,
            'gender' => match ($user->karyawan?->jk_karyawan) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => 'Laki-laki',
            },
            'phone' => $user->no_hp ?? '',
            'address' => $user->alamat ?? '',
        ];

        $this->resetValidation();
    }

    private function resetPasswordForm(): void
    {
        $this->passwordForm = [
            'current' => '',
            'new' => '',
            'confirmation' => '',
        ];

        $this->resetValidation();
    }
}