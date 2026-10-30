<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app', [
    'title' => 'Masuk | Presensi Pintar',
])]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        $user = Auth::user();

        if (
            $user?->role === 'admin'
            && $user->status === 'aktif'
        ) {
            $this->redirectRoute('admin.dashboard');
        }
    }

    public function login(): void
    {
        $data = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = Str::lower(trim($data['email']));

        // Batas percobaan berdasarkan email dan alamat IP.
        $key = 'admin-login:'.hash(
            'sha256',
            $email.'|'.request()->ip()
        );

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->password = '';

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    .RateLimiter::availableIn($key).' detik.',
            ]);
        }

        // Role dan status diperiksa langsung oleh database.
        if (! Auth::attempt([
            'email' => $email,
            'password' => $data['password'],
            'role' => 'admin',
            'status' => 'aktif',
        ], $this->remember)) {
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

        $this->redirectRoute('admin.dashboard');
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'copyrightYear' => now('Asia/Jakarta')->year,
        ]);
    }
}