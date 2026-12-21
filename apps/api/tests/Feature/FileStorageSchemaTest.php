<?php

use App\Models\File;
use App\Models\Folder;
use App\Models\User;

it('associates a file with one folder and allows files in the root', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $file = File::factory()->for($user)->for($folder)->create();
    $rootFile = File::factory()->for($user)->create();

    expect($file->folder->is($folder))->toBeTrue();
    expect($folder->files->modelKeys())->toBe([$file->id]);
    expect($rootFile->folder)->toBeNull();
});

it('allows different users to create folders with the same name', function () {
    $firstFolder = Folder::factory()->create(['name' => 'Documents']);
    $secondFolder = Folder::factory()->create(['name' => 'Documents']);

    expect($firstFolder->user_id)->not->toBe($secondFolder->user_id);
    expect($secondFolder->name)->toBe('Documents');
});
