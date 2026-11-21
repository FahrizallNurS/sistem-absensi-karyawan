<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveKaryawan
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login', ['mode' => 'karyawan']);
        }

        $role = strtolower((string) ($user->role ?? ''));
        $isActive = (bool) ($user->is_active ?? (($user->status ?? 'aktif') === 'aktif'));

        if ($role !== 'karyawan' || ! $isActive || $user->karyawan === null) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login', ['mode' => 'karyawan'])
                ->withErrors(['email' => 'Akun karyawan tidak aktif atau tidak memiliki akses.']);
        }

        return $next($request);
    }
}