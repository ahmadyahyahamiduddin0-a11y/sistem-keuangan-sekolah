<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;
            if (! $user) {
                return;
            }

            activity('auth')
                ->causedBy($user)
                ->event('login')
                ->withProperties([
                    'nama' => $user->name ?? '-',
                    'email' => $user->email ?? '-',
                    'role' => method_exists($user, 'getRoleNames') ? $user->getRoleNames()->implode(', ') : '-',
                    'ip' => request()?->ip(),
                    'user_agent' => mb_substr((string) request()?->userAgent(), 0, 255),
                ])
                ->log("Pengguna {$user->name} berhasil login ke sistem.");
        });

        Event::listen(Logout::class, function (Logout $event): void {
            $user = $event->user;
            if (! $user) {
                return;
            }

            activity('auth')
                ->causedBy($user)
                ->event('logout')
                ->withProperties([
                    'nama' => $user->name ?? '-',
                    'email' => $user->email ?? '-',
                    'ip' => request()?->ip(),
                ])
                ->log("Pengguna {$user->name} logout dari sistem.");
        });
    }
}
