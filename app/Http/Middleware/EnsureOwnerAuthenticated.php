<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerAuthenticated
{
    /**
     * Block access to Owner pages unless the Owner login session exists.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->get('owner_authenticated', false)) {
            return $this->disableBrowserCache(
                redirect()->guest(route('owner.login'))
            );
        }

        $response = $next($request);

        return $this->disableBrowserCache($response);
    }

    /**
     * Prevent protected pages from being restored from browser cache after logout.
     */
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
