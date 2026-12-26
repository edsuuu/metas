<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Lockout;
use App\Listeners\LogSecurityEvent;
use Carbon\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('production')) {
            $this->app['request']->server->set('HTTPS', true);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Vite::prefetch(concurrency: 3);

        // Sem isto o Carbon escreve "há 0 segundo" no lugar de "agora".
        Carbon::setHumanDiffOptions(Carbon::NO_ZERO_DIFF | Carbon::JUST_NOW);

        Event::listen([
            Login::class,
            Failed::class,
            Logout::class,
            Lockout::class,
        ], LogSecurityEvent::class);

        Livewire::addPersistentMiddleware(RoleOrPermissionMiddleware::class);

        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols();
        });
    }
}
