<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app', [
    'title' => 'Masuk | Presensi Pintar',
])]
class Login extends Component
{
    public string $loginAs = 'admin';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        $requestedMode = request()->query('mode');
        if (in_array($requestedMode, ['admin', 'owner'], true)) {
            $this->loginAs = $requestedMode;
        }

        $user = Auth::user();

        if ($user?->canAccessAdminPanel()) {
            $this->redirectRoute('admin.dashboard');
            return;
        }

        if ($user?->canAccessOwnerPanel()) {
            $this->redirectRoute('owner.dashboard');
            return;
        }

        // Karyawan atau akun yang tidak berhak tidak boleh
        // mempertahankan sesi panel melalui halaman login.
        if ($user !== null) {
            Auth::logout();

            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    public function updatedLoginAs(): void
    {
        $this->resetValidation();
        $this->password = '';
    }

    public function login(): void
    {
        $data = $this->validate([
            'email' => ['required', 'string', 'email', 'max:100'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
            'loginAs' => ['required', Rule::in(['admin', 'owner'])],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = Str::lower(trim($data['email']));

        // Batas percobaan dipisahkan berdasarkan mode login.
        $key = 'panel-login:' . hash(
            'sha256',
            $this->loginAs . '|' . $email . '|' . request()->ip()
        );

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->password = '';

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    . RateLimiter::availableIn($key) . ' detik.',
            ]);
        }

        // Akun hanya dapat masuk melalui mode yang sesuai dengan rolenya.
        if (! Auth::attemptWhen(
            ['email' => $email, 'password' => $data['password']],
            fn (User $user): bool => $this->loginAs === 'owner'
                ? $user->canAccessOwnerPanel()
                : $user->canAccessAdminPanel(),
            $this->remember,
        )) {
            RateLimiter::hit($key, 60);

            $this->password = '';

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        RateLimiter::clear($key);

        // Mencegah session fixation.
        request()->session()->regenerate();

        $this->password = '';

        $user = Auth::user();

        if ($this->loginAs === 'admin' && $user?->canAccessAdminPanel()) {
            $this->redirectRoute('admin.dashboard');
            return;
        }

        if ($this->loginAs === 'owner' && $user?->canAccessOwnerPanel()) {
            $this->redirectRoute('owner.dashboard');
            return;
        }

        // Pengamanan tambahan jika hak akses berubah ketika login.
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        throw ValidationException::withMessages([
            'email' => 'Akun tidak memiliki akses ke panel.',
        ]);
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'copyrightYear' => now('Asia/Jakarta')->year,
        ]);
    }
}
