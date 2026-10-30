<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAdmin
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
        if ($user->status !== 'aktif') {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        // Hanya Admin yang boleh mengakses panel ini.
        abort_unless($user->role === 'admin', 403);

        return $next($request);
    }
}
