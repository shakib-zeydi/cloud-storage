<?php

namespace App\Providers;

use App\Models\File;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        User::resolveRelationUsing('files', fn (User $user) => $user->hasMany(File::class));
        User::resolveRelationUsing('folders', fn (User $user) => $user->hasMany(Folder::class));

        LogViewer::auth(function (Request $request) {
            return $request->user() && $request->user()->email === 'shakibzeidi317@gmail.com';
        });

        Gate::define('viewApiDocs', function (User $user) {
            return $user->email === 'shakibzeidi317@gmail.com';
        });
    }
}
