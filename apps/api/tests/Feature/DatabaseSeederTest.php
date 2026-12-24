<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Models\User;
use Modules\Storage\Database\Seeders\FileSeeder;
use Modules\Storage\Database\Seeders\FolderSeeder;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;

test('database seeder creates consistent persian user storage', function () {
    Storage::fake('ftp');

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(10)
        ->and(Folder::count())->toBe(30)
        ->and(File::count())->toBe(40);

    foreach (User::with(['folders', 'files'])->get() as $user) {
        expect($user->name)->toMatch('/[\x{0600}-\x{06FF}]/u')
            ->and($user->quota_bytes)->toBe(5 * 1024 ** 3)
            ->and($user->quota_bytes_used)->toBe($user->files->sum('size'))
            ->and($user->folders)->toHaveCount(3)
            ->and($user->files)->toHaveCount(4);

        foreach ($user->folders as $folder) {
            expect($folder->name)->toMatch('/\A\p{L}+(?:-\p{L}+)*\z/u');
            if ($folder->parent_id !== null) {
                expect($user->folders->contains('id', $folder->parent_id))->toBeTrue();
            }
        }

        foreach ($user->files as $file) {
            Storage::disk('ftp')->assertExists($file->path);
            expect(Storage::disk('ftp')->size($file->path))->toBe($file->size)
                ->and($file->folder_id === null || $user->folders->contains('id', $file->folder_id))->toBeTrue();
        }
    }
});

test('individual folder and file seeders use existing users and respect quota', function () {
    Storage::fake('ftp');
    $user = User::factory()->create();
    $fullUser = User::factory()->create(['quota_bytes' => 0]);

    $this->seed(FolderSeeder::class);
    $this->seed(FileSeeder::class);

    expect($user->folders()->count())->toBe(3)
        ->and($user->files()->count())->toBe(4)
        ->and($user->fresh()->quota_bytes_used)->toBe($user->files()->sum('size'))
        ->and($fullUser->files()->count())->toBe(0);
});
