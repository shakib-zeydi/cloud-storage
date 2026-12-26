<?php

namespace App\Providers;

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
        LogViewer::auth(function (Request $request) {
            return $request->user() && $request->user()->email === 'shakibzeidi317@gmail.com';
        });

        Gate::define('viewApiDocs', function (User $user) {
            return $user->email === 'shakibzeidi317@gmail.com';
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
