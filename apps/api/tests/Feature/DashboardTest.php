<?php

use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;

test('dashboard requires authentication and email verification', function () {
    $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create())
        ->getJson('/api/v1/dashboard')->assertStatus(409);
});

test('dashboard reports owned active file categories and five latest uploads', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $types = [
        ['image/png', 10], ['application/pdf', 20], ['video/mp4', 30],
        ['audio/mpeg', 40], ['application/zip', 50], ['text/plain', 60],
    ];

    foreach ($types as $index => [$mime, $size]) {
        File::factory()->for($user)->create([
            'name' => "file-{$index}", 'folder_id' => $folder->id,
            'mime_type' => $mime, 'size' => $size,
            'created_at' => now()->subDays(6 - $index),
        ]);
    }

    File::factory()->for($user)->create(['size' => 77, 'mime_type' => 'image/png'])->delete();
    File::factory()->create(['size' => 999, 'mime_type' => 'image/png']);

    $this->actingAs($user)->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.categories.images.count', 1)
        ->assertJsonPath('data.categories.images.size', 10)
        ->assertJsonPath('data.categories.documents.count', 2)
        ->assertJsonPath('data.categories.documents.size', 80)
        ->assertJsonPath('data.categories.videos.size', 30)
        ->assertJsonPath('data.categories.audio.size', 40)
        ->assertJsonPath('data.categories.other.size', 50)
        ->assertJsonPath('data.trash_size', 77)
        ->assertJsonCount(5, 'data.recent_files')
        ->assertJsonPath('data.recent_files.0.name', 'file-5')
        ->assertJsonPath('data.recent_files.4.name', 'file-1')
        ->assertJsonMissingPath('data.recent_files.0.path');
});

test('empty dashboard reports zero counts and no recent files', function () {
    $this->actingAs(User::factory()->create())->getJson('/api/v1/dashboard')
        ->assertOk()->assertJsonCount(0, 'data.recent_files')
        ->assertJsonPath('data.categories.documents.count', 0)
        ->assertJsonPath('data.categories.other.size', 0)
        ->assertJsonPath('data.trash_size', 0);
});
