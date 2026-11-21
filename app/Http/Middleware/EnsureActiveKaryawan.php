<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveKaryawan
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        // Pengguna belum login.
        if ($user === null) {
            return redirect()->route('login');
        }

        // Akun nonaktif tidak boleh mempertahankan session.
        if (! $user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        // Hanya Karyawan yang boleh mengakses panel ini.
        abort_unless($user->canAccessKaryawanPanel(), 403);

        return $next($request);
    }
}