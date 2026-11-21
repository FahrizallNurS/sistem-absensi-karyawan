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

        // Pengguna belum login.
        if ($user === null) {
            return redirect()->route('login', ['mode' => 'karyawan']);
        }

        $isActive = (bool) ($user->is_active ?? (($user->status ?? 'aktif') === 'aktif'));

        // Akun nonaktif tidak boleh mempertahankan session.
        if (! $isActive) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login', ['mode' => 'karyawan'])
                ->withErrors(['email' => 'Akun karyawan tidak aktif atau tidak memiliki akses.']);
        }

        // Pastikan punya hak akses panel karyawan dan data profil karyawan valid.
        if (! $user->canAccessKaryawanPanel() || $user->karyawan === null) {
            abort(403, 'Anda tidak memiliki akses ke panel karyawan.');
        }

        return $next($request);
    }
}