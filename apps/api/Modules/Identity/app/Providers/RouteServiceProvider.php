<?php

namespace Modules\Identity\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Exceptions\ModuleNotFoundException;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Identity';

    /**
     * Register any model bindings or pattern based filters before the routes load.
     *
     * The routes load after the application's routes, unless Laravel uses the route cache.
     */
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->app->booted(fn () => $this->map());
        }
    }

    /**
     * Define the routes for the application.
     * @throws ModuleNotFoundException
     */
    public function map(): void
    {
        $this->mapApiRoutes();
        $this->mapWebRoutes();
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     * @throws ModuleNotFoundException
     */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     * @throws ModuleNotFoundException
     */
    protected function mapApiRoutes(): void
    {
        Route::middleware('api')->prefix('api')->group(module_path($this->name, '/routes/api.php'));
    }
}
