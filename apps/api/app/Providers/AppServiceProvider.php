<?php

namespace App\Providers;

use Illuminate\Auth\Access\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Modules\Identity\Models\User;
use Opcodes\LogViewer\Facades\LogViewer;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        LogViewer::auth(function (Request $request) {
            abort_unless($request->user()?->is_admin, 404);
            return true;
        });

        Gate::define('viewApiDocs', function (?User $user) {
            return $user?->is_admin ? Response::allow() : Response::denyAsNotFound();
        });
    }
}
