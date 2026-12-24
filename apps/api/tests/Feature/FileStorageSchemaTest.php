<?php

use App\Models\File;
use App\Models\Folder;
use Illuminate\Database\QueryException;
use Modules\Identity\Models\User;

it('associates a file with one folder and allows files in the root', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $file = File::factory()->for($user)->for($folder)->create();
    $rootFile = File::factory()->for($user)->create();

    expect($file->folder->is($folder))->toBeTrue();
    expect($folder->files->modelKeys())->toBe([$file->id]);
    expect($rootFile->folder)->toBeNull();
});

it('rejects duplicate folder names across users', function () {
    Folder::factory()->create(['name' => 'Documents']);

    expect(fn () => Folder::factory()->create(['name' => 'Documents']))
        ->toThrow(QueryException::class);
});
