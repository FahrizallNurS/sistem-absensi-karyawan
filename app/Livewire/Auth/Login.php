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
    public string $loginAs = 'karyawan';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        $requestedMode = request()->query('mode');
        if (in_array($requestedMode, ['karyawan', 'admin', 'owner'], true)) {
            $this->loginAs = $requestedMode;
        }

        $user = Auth::user();

        if ($user !== null) {
            if ($this->canAccessKaryawanPanel($user)) {
                $this->redirectRoute('karyawan.beranda.index');
                return;
            }

            if ($user->canAccessAdminPanel()) {
                $this->redirectRoute('admin.dashboard');
                return;
            }

            if ($user->canAccessOwnerPanel()) {
                $this->redirectRoute('owner.dashboard');
                return;
            }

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
            'loginAs' => ['required', Rule::in(['karyawan', 'admin', 'owner'])],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = Str::lower(trim($data['email']));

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

        if (! Auth::attemptWhen(
            ['email' => $email, 'password' => $data['password']],
            fn (User $user): bool => match ($this->loginAs) {
                'karyawan' => $this->canAccessKaryawanPanel($user),
                'owner' => $user->canAccessOwnerPanel(),
                default => $user->canAccessAdminPanel(),
            },
            $this->remember,
        )) {
            RateLimiter::hit($key, 60);

            $this->password = '';

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        RateLimiter::clear($key);

        request()->session()->regenerate();

        $this->password = '';

        $user = Auth::user();

        if ($this->loginAs === 'karyawan' && $user !== null && $this->canAccessKaryawanPanel($user)) {
            $this->redirectRoute('karyawan.beranda.index');
            return;
        }

        if ($this->loginAs === 'admin' && $user?->canAccessAdminPanel()) {
            $this->redirectRoute('admin.dashboard');
            return;
        }

        if ($this->loginAs === 'owner' && $user?->canAccessOwnerPanel()) {
            $this->redirectRoute('owner.dashboard');
            return;
        }

        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        throw ValidationException::withMessages([
            'email' => 'Akun tidak memiliki akses ke panel.',
        ]);
    }

    private function canAccessKaryawanPanel(User $user): bool
    {
        if (method_exists($user, 'canAccessKaryawanPanel')) {
            return (bool) $user->canAccessKaryawanPanel();
        }

        $role = strtolower((string) ($user->role ?? ''));
        $isActive = (bool) ($user->is_active ?? (($user->status ?? 'aktif') === 'aktif'));

        return $role === 'karyawan' && $isActive && $user->karyawan !== null;
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'copyrightYear' => now('Asia/Jakarta')->year,
        ]);
    }
}