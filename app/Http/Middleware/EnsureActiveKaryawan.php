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

        // Akun nonaktif tidak boleh mempertahankan session.
        if (! $user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login', ['mode' => 'karyawan'])
                ->withErrors(['email' => 'Akun karyawan tidak aktif atau tidak memiliki akses.']);
        }

        // Hanya Karyawan (aktif + punya data karyawan) yang boleh masuk panel ini.
        abort_unless($user->canAccessKaryawanPanel(), 403);

        return $next($request);
    }
}
