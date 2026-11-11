<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Pengguna belum login.
        if ($user === null) {
            return $this->disableBrowserCache(
                redirect()->guest(route('login'))
            );
        }

        // Akun yang dinonaktifkan tidak boleh mempertahankan sesi.
        if (! $user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->disableBrowserCache(
                redirect()->route('login')
            );
        }

        // Hanya Owner aktif yang boleh mengakses panel Owner.
        abort_unless($user->canAccessOwnerPanel(), 403);

        return $this->disableBrowserCache($next($request));
    }

    private function disableBrowserCache(Response $response): Response
    {
        $response->headers->set(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, max-age=0, private'
        );

        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
