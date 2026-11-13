<?php

namespace App\Livewire\Owner\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('owner.layouts.app', ['title' => 'Kelola Profil', 'livewirePage' => true])]
class Index extends Component
{
    use WithFileUploads;

    public string $fullName = '';
    public string $gender = '';
    public string $phone = '';
    public string $address = '';
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';
    public mixed $photo = null;
    public bool $editing = false;
    public bool $editingPassword = false;
    public string $notice = '';
    public string $noticeType = 'success';
    public string $photoNotice = '';
    public string $photoNoticeType = 'success';
    public string $passwordNotice = '';
    public string $passwordNoticeType = 'success';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        $this->loadProfile();
    }

    public function updatedPhone(string $value): void
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '62')) $digits = substr($digits, 2);
        $this->phone = substr(ltrim($digits, '0'), 0, 13);
    }

    public function beginEditing(): void
    {
        $this->loadProfile();
        $this->editing = true;
        $this->notice = '';
    }

    public function cancelEditing(): void
    {
        $this->loadProfile();
        $this->photo = null;
        $this->editing = false;
    }

    public function saveProfile(): void
    {
        if ($this->throttled('profile', 10)) {
            $this->flashNotice('Terlalu banyak perubahan profil. Coba lagi sebentar.', 'error');
            return;
        }

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'phone' => ['nullable', 'string', 'regex:/^8[0-9]{7,12}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'fullName.required' => 'Nama lengkap wajib diisi.',
            'gender.in' => 'Jenis kelamin yang dipilih tidak valid.',
            'phone.regex' => 'Nomor HP harus 8–13 digit dan diawali angka 8. Masukkan tanpa 0 atau +62.',
        ]);

        $user = $this->owner();
        $user->nama = trim($validated['fullName']);
        $user->jenis_kelamin = match ($validated['gender'] ?? null) {
            'Laki-laki' => 'L',
            'Perempuan' => 'P',
            default => null,
        };
        $user->no_hp = filled($validated['phone'] ?? null) ? '+62'.trim($validated['phone']) : null;
        $user->alamat = filled($validated['address'] ?? null) ? trim($validated['address']) : null;
        $user->save();

        $this->editing = false;
        $this->flashNotice('Perubahan profil berhasil disimpan.');
    }

    public function savePhoto(): void
    {
        if ($this->throttled('photo', 10)) {
            $this->flashPhotoNotice('Terlalu banyak percobaan unggah foto. Coba lagi sebentar.', 'error');
            return;
        }

        $validated = $this->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'File yang dipilih harus berupa gambar.',
            'photo.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = $this->owner();
        $directory = 'owner-profiles/'.$user->id;
        $oldPath = $user->profil_foto_path;
        $newPath = $validated['photo']->store($directory, 'owner_documents');

        if (! is_string($newPath) || $newPath === '') {
            $this->flashPhotoNotice('Foto profil gagal disimpan. Silakan coba kembali.', 'error');
            return;
        }

        try {
            $user->profil_foto_path = $newPath;
            $user->save();
        } catch (\Throwable $exception) {
            Storage::disk('owner_documents')->delete($newPath);
            report($exception);
            $this->flashPhotoNotice('Foto profil gagal disimpan. Silakan coba kembali.', 'error');
            return;
        }

        if (is_string($oldPath) && str_starts_with($oldPath, $directory.'/') && $oldPath !== $newPath) {
            Storage::disk('owner_documents')->delete($oldPath);
        }

        $this->photo = null;
        $photoUrl = route('owner.profil.photo', ['v' => $user->fresh()->updated_at?->timestamp]);
        $this->dispatch('owner-profile-photo-updated', url: $photoUrl);
        $this->flashPhotoNotice('Foto profil berhasil disimpan.');
    }

    public function beginPasswordEdit(): void
    {
        $this->resetPasswordForm();
        $this->editingPassword = true;
        $this->passwordNotice = '';
    }

    public function cancelPasswordEdit(): void
    {
        $this->resetPasswordForm();
        $this->editingPassword = false;
    }

    public function savePassword(): void
    {
        if ($this->throttled('password', 5)) {
            $this->flashPasswordNotice('Terlalu banyak percobaan mengubah password. Coba lagi sebentar.', 'error');
            return;
        }

        $validated = $this->validate([
            'currentPassword' => ['required', 'current_password:web'],
            'newPassword' => ['required', 'string', 'min:8', 'max:72', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Password saat ini wajib diisi.',
            'currentPassword.current_password' => 'Password saat ini tidak sesuai.',
            'newPassword.min' => 'Password baru minimal 8 karakter.',
            'newPassword.regex' => 'Password baru harus mengandung huruf dan angka.',
            'newPasswordConfirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'newPasswordConfirmation.same' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $this->owner();
        $user->password = $validated['newPassword'];
        $user->save();
        RateLimiter::clear($this->rateLimitKey('password'));
        $this->resetPasswordForm();
        $this->editingPassword = false;
        $this->flashPasswordNotice('Password akun berhasil diperbarui.');
    }

    public function clearNotice(): void
    {
        $this->notice = '';
    }

    public function clearPhotoNotice(): void
    {
        $this->photoNotice = '';
    }

    public function clearPasswordNotice(): void
    {
        $this->passwordNotice = '';
    }

    private function owner(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessOwnerPanel(), 403);
        return $user;
    }

    private function throttled(string $action, int $maxAttempts): bool
    {
        $key = $this->rateLimitKey($action);
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) return true;

        RateLimiter::hit($key, 60);
        return false;
    }

    private function rateLimitKey(string $action): string
    {
        return 'owner-profile:'.$action.':'.$this->owner()->getAuthIdentifier();
    }

    private function loadProfile(): void
    {
        $user = $this->owner();
        $this->fullName = (string) $user->nama;
        $this->gender = match ($user->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '',
        };
        $phone = preg_replace('/\D+/', '', (string) $user->no_hp) ?? '';
        if (str_starts_with($phone, '62')) $phone = substr($phone, 2);
        $this->phone = ltrim($phone, '0');
        $this->address = (string) ($user->alamat ?? '');
    }

    private function resetPasswordForm(): void
    {
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetValidation(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
    }

    private function flashNotice(string $message, string $type = 'success'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }

    private function flashPhotoNotice(string $message, string $type = 'success'): void
    {
        $this->photoNotice = $message;
        $this->photoNoticeType = $type;
    }

    private function flashPasswordNotice(string $message, string $type = 'success'): void
    {
        $this->passwordNotice = $message;
        $this->passwordNoticeType = $type;
    }

    public function render(): View
    {
        $user = $this->owner();
        $nameParts = preg_split('/\s+/', trim((string) $user->nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = mb_strtoupper(implode('', array_map(static fn (string $part): string => mb_substr($part, 0, 1), array_slice($nameParts, 0, 2))));

        return view('livewire.owner.profile.index', [
            'profile' => [
                'display_name' => $user->nama,
                'email' => $user->email,
                'photo_url' => $user->profil_foto_path ? route('owner.profil.photo', ['v' => $user->updated_at?->timestamp]) : '',
                'initials' => $initials !== '' ? $initials : 'OW',
            ],
        ]);
    }
}
