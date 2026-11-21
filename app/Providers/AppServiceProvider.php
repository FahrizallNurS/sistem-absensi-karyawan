<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActiveAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_contains(request()->getHost(), 'trycloudflare.com')) {
            URL::forceScheme('https');
        }

        // Middleware custom tetap berjalan pada update Livewire.
        Livewire::addPersistentMiddleware([
            EnsureActiveAdmin::class,
        ]);

        // Identitas sidebar dan topbar dari akun login.
        View::composer([
            'components.layout.topbar',
            'components.layout.sidebar',
            
        ], function ($view): void {
            $user = Auth::user();

            if ($user === null) {
                return;
            }

            $initials = collect(
                preg_split('/\s+/u', trim($user->nama))
            )
                ->filter()
                ->take(2)
                ->map(
                    fn (string $part): string =>
                        Str::upper(mb_substr($part, 0, 1))
                )
                ->implode('');

            $view->with('adminIdentity', [
                'name' => $user->nama,
                'email' => $user->email,
                'position' => 'Administrator',
                'initials' => $initials ?: 'A',
                'profile_photo_url' => $user->profile_photo_url,
            ]);
        });
    }
}