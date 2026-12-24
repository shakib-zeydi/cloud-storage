<?php

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;

test('file endpoints require authentication and verified email', function () {
    $this->postJson('/api/v1/files')->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create())
        ->getJson('/api/v1/files/trash')->assertStatus(409);
});

test('upload stores the actual bytes privately and updates quota', function () {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes' => 100, 'quota_bytes_used' => 0]);
    $folder = Folder::factory()->for($user)->create(['name' => 'اسناد']);
    $upload = UploadedFile::fake()->createWithContent('گزارش.txt', 'hello');

    $response = $this->actingAs($user)->postJson('/api/v1/files', ['file' => $upload, 'folder' => 'اسناد'])
        ->assertCreated()->assertJsonPath('data.name', 'گزارش.txt')
        ->assertJsonPath('data.folder', 'اسناد')->assertJsonPath('data.size', 5)
        ->assertJsonMissingPath('data.path');

    $file = File::findOrFail($response->json('data.id'));
    expect($file->folder_id)->toBe($folder->id)
        ->and($user->fresh()->quota_bytes_used)->toBe(5)
        ->and(Storage::disk('ftp')->get($file->path))->toBe('hello');
    $this->getJson('/api/v1/explorer?folder='.urlencode('اسناد'))
        ->assertOk()->assertJsonPath('data.data.0.name', 'گزارش.txt');
});

test('upload without a folder stores the file in the root and updates quota', function () {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes' => 100, 'quota_bytes_used' => 0]);

    $response = $this->actingAs($user)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->createWithContent('root.txt', 'hello'),
    ])->assertCreated()->assertJsonPath('data.folder', null);

    $file = File::findOrFail($response->json('data.id'));
    expect($file->folder_id)->toBeNull()
        ->and($user->fresh()->quota_bytes_used)->toBe(5)
        ->and(Storage::disk('ftp')->get($file->path))->toBe('hello');

    $this->getJson('/api/v1/explorer')->assertOk()->assertJsonPath('data.data.0.name', 'root.txt');
});

test('upload can exactly fill quota but rejects files exceeding it', function () {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes' => 5, 'quota_bytes_used' => 0]);

    $this->actingAs($user)->postJson('/api/v1/files', ['file' => UploadedFile::fake()->createWithContent('first.txt', 'hello')])
        ->assertCreated();
    $this->postJson('/api/v1/files', ['file' => UploadedFile::fake()->createWithContent('second.txt', 'x')])
        ->assertUnprocessable()->assertJsonValidationErrors('file');
    expect($user->fresh()->quota_bytes_used)->toBe(5)
        ->and($user->files()->count())->toBe(1)
        ->and(Storage::disk('ftp')->allFiles())->toHaveCount(1);
});

test('a storage failure leaves no file record or quota usage', function () {
    $user = User::factory()->create(['quota_bytes' => 100, 'quota_bytes_used' => 0]);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('putFileAs')->once()->andReturn(false);
    $disk->shouldReceive('delete')->once()->andReturn(true);
    Storage::shouldReceive('disk')->with('ftp')->once()->andReturn($disk);

    $this->actingAs($user)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->createWithContent('example.txt', 'hello'),
    ])->assertInternalServerError();

    expect($user->fresh()->quota_bytes_used)->toBe(0)->and($user->files()->count())->toBe(0);
});

test('upload rejects missing quota and foreign or deleted folders', function (string $case) {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes' => 100]);
    if ($case === 'no quota') {
        $user->update(['quota_bytes' => null]);
    }
    $folder = $case === 'foreign'
        ? Folder::factory()->create(['name' => 'Target'])
        : Folder::factory()->for($user)->create(['name' => 'Target']);
    if ($case === 'deleted') {
        $folder->delete();
    }

    $this->actingAs($user)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->createWithContent('example.txt', 'hello'),
        'folder' => 'Target',
    ])->assertUnprocessable()->assertJsonValidationErrors($case === 'no quota' ? 'file' : 'folder');

    expect($user->fresh()->quota_bytes_used)->toBe(0)
        ->and($user->files()->count())->toBe(0)
        ->and(Storage::disk('ftp')->allFiles())->toBeEmpty();
})->with(['no quota', 'foreign', 'deleted']);

test('users cannot access or change another user files', function () {
    Storage::fake('ftp');
    $user = User::factory()->create();
    $file = File::factory()->create(['name' => 'secret.txt']);
    Storage::disk('ftp')->put($file->path, 'secret');
    $trashed = File::factory()->create();
    $trashed->delete();

    $this->actingAs($user)->getJson('/api/v1/files/'.$file->id)->assertNotFound();
    $this->getJson('/api/v1/files/'.$file->id.'/download')->assertNotFound();
    $this->patchJson('/api/v1/files/'.$file->id, ['name' => 'changed.txt'])->assertNotFound();
    $this->deleteJson('/api/v1/files/'.$file->id)->assertNotFound();
    $this->postJson('/api/v1/files/'.$trashed->id.'/restore')->assertNotFound();
    $this->deleteJson('/api/v1/files/'.$trashed->id.'/permanent')->assertNotFound();
    $this->assertDatabaseHas('files', ['id' => $file->id, 'name' => 'secret.txt', 'deleted_at' => null]);
    Storage::disk('ftp')->assertExists($file->path);
});

test('owners can download files as attachments without exposing the storage path', function () {
    Storage::fake('ftp');
    $user = User::factory()->create();
    $file = File::factory()->for($user)->create(['name' => 'گزارش.txt']);
    Storage::disk('ftp')->put($file->path, 'contents');

    $this->actingAs($user)->getJson('/api/v1/files/'.$file->id)
        ->assertOk()->assertJsonPath('data.name', 'گزارش.txt')->assertJsonMissingPath('data.path');
    $response = $this->get('/api/v1/files/'.$file->id.'/download')->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->streamedContent())->toBe('contents');
});

test('renaming and moving validates ownership without changing quota', function () {
    $user = User::factory()->create(['quota_bytes_used' => 10]);
    $folder = Folder::factory()->for($user)->create(['name' => 'Target']);
    Folder::factory()->create(['name' => 'Foreign']);
    $file = File::factory()->for($user)->create(['name' => 'before.txt', 'size' => 10]);

    $this->actingAs($user)->patchJson('/api/v1/files/'.$file->id, ['name' => 'after.pdf', 'folder' => 'Target'])
        ->assertOk()->assertJsonPath('data.name', 'after.pdf')->assertJsonPath('data.folder', 'Target');
    $this->assertDatabaseHas('files', ['id' => $file->id, 'folder_id' => $folder->id, 'extension' => 'pdf']);
    $this->patchJson('/api/v1/files/'.$file->id, ['folder' => 'Foreign'])
        ->assertUnprocessable()->assertJsonValidationErrors('folder');
    $this->patchJson('/api/v1/files/'.$file->id, ['name' => '../bad'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->patchJson('/api/v1/files/'.$file->id, ['folder' => null])->assertOk();
    expect($file->fresh()->folder_id)->toBeNull()->and($user->fresh()->quota_bytes_used)->toBe(10);
});

test('trash and restore retain quota and bytes while excluding deleted files from explorer', function () {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes_used' => 5]);
    $file = File::factory()->for($user)->create(['name' => 'note.txt', 'size' => 5]);
    Storage::disk('ftp')->put($file->path, 'hello');

    $this->actingAs($user)->deleteJson('/api/v1/files/'.$file->id)->assertOk();
    $this->assertSoftDeleted($file);
    $this->getJson('/api/v1/explorer')->assertOk()->assertJsonCount(0, 'data.data');
    $this->getJson('/api/v1/files/'.$file->id.'/download')->assertNotFound();
    $this->getJson('/api/v1/files/trash')->assertOk()->assertJsonPath('data.0.id', $file->id)
        ->assertJsonPath('meta.total', 1)->assertJsonMissingPath('data.0.path');
    $this->postJson('/api/v1/files/'.$file->id.'/restore')->assertOk();
    expect($file->fresh()->deleted_at)->toBeNull()->and($user->fresh()->quota_bytes_used)->toBe(5);
    Storage::disk('ftp')->assertExists($file->path);
});

test('permanent deletion requires trash and releases quota once', function () {
    Storage::fake('ftp');
    $user = User::factory()->create(['quota_bytes_used' => 5]);
    $file = File::factory()->for($user)->create(['size' => 5]);
    Storage::disk('ftp')->put($file->path, 'hello');

    $this->actingAs($user)->deleteJson('/api/v1/files/'.$file->id.'/permanent')->assertNotFound();
    $this->deleteJson('/api/v1/files/'.$file->id)->assertOk();
    $this->deleteJson('/api/v1/files/'.$file->id.'/permanent')->assertOk();
    $this->deleteJson('/api/v1/files/'.$file->id.'/permanent')->assertNotFound();
    $this->assertDatabaseMissing('files', ['id' => $file->id]);
    expect($user->fresh()->quota_bytes_used)->toBe(0);
    Storage::disk('ftp')->assertMissing($file->path);
});

test('failed permanent deletion retains metadata and quota', function () {
    $user = User::factory()->create(['quota_bytes_used' => 5]);
    $file = File::factory()->for($user)->create(['size' => 5]);
    $file->delete();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('exists')->once()->with($file->path)->andReturn(true);
    $disk->shouldReceive('delete')->once()->with($file->path)->andReturn(false);
    Storage::shouldReceive('disk')->with('ftp')->once()->andReturn($disk);

    $this->actingAs($user)->deleteJson('/api/v1/files/'.$file->id.'/permanent')->assertInternalServerError();
    $this->assertSoftDeleted($file);
    expect($user->fresh()->quota_bytes_used)->toBe(5);
});

test('trash includes only the current users deleted files and paginates', function () {
    $user = User::factory()->create();
    $own = File::factory()->for($user)->count(2)->create();
    foreach ($own as $file) {
        $file->delete();
    }
    File::factory()->create()->delete();
    File::factory()->for($user)->create();

    $this->actingAs($user)->getJson('/api/v1/files/trash?per_page=1&page=2')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2)->assertJsonPath('meta.last_page', 2);
});

test('a file cannot be restored into a deleted folder', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $file = File::factory()->for($user)->create(['folder_id' => $folder->id]);
    $file->delete();
    $folder->delete();

    $this->actingAs($user)->postJson('/api/v1/files/'.$file->id.'/restore')
        ->assertUnprocessable()->assertJsonValidationErrors('folder');
    $this->assertSoftDeleted($file);
});
