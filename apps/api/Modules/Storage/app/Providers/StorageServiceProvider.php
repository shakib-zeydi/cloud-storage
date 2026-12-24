<?php

namespace Modules\Storage\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;
use Nwidart\Modules\Support\ModuleServiceProvider;

class StorageServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        User::resolveRelationUsing('files', fn (User $user) => $user->hasMany(File::class));
        User::resolveRelationUsing('folders', fn (User $user) => $user->hasMany(Folder::class));
    }

    /**
     * The name of the module.
     */
    protected string $name = 'Storage';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'storage';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:storage:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     *
     * @param  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
