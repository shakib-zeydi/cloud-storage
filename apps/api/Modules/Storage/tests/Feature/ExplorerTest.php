<?php

use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;

test('explorer requires authentication and verified email', function () {
    $this->getJson('/api/v1/explorer')->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create())
        ->getJson('/api/v1/explorer')->assertStatus(409);
});

test('root lists only direct active items owned by the user', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'اسناد']);
    Folder::factory()->for($user)->create(['name' => 'زیرپوشه', 'parent_id' => $folder->id]);
    File::factory()->for($user)->create(['name' => 'گزارش.pdf', 'size' => 2048]);
    File::factory()->for($user)->create(['name' => 'داخل.txt', 'folder_id' => $folder->id]);
    Folder::factory()->create(['name' => 'دیگری']);
    File::factory()->create(['name' => 'دیگری.txt']);
    Folder::factory()->for($user)->create(['name' => 'حذفشده'])->delete();
    File::factory()->for($user)->create(['name' => 'حذف.txt'])->delete();

    $this->actingAs($user)->getJson('/api/v1/explorer')
        ->assertOk()->assertJsonPath('success', true)->assertJsonCount(2, 'data.data')
        ->assertJsonPath('data.folder', null)
        ->assertJsonPath('data.data.0.type', 'folder')
        ->assertJsonPath('data.data.0.name', 'اسناد')
        ->assertJsonPath('data.data.1.type', 'file')
        ->assertJsonPath('data.data.1.name', 'گزارش.pdf')
        ->assertJsonPath('data.data.1.size', 2048)
        ->assertJsonMissingPath('data.data.1.path')
        ->assertJsonPath('data.meta.total', 2);
});

test('a named folder lists its direct items and parent', function () {
    $user = User::factory()->create();
    $parent = Folder::factory()->for($user)->create(['name' => 'اصلی']);
    $folder = Folder::factory()->for($user)->create(['name' => 'اسناد', 'parent_id' => $parent->id]);
    $child = Folder::factory()->for($user)->create(['name' => 'فرزند', 'parent_id' => $folder->id]);
    File::factory()->for($user)->create(['name' => 'گزارش.txt', 'folder_id' => $folder->id]);
    File::factory()->for($user)->create(['name' => 'عمیق.txt', 'folder_id' => $child->id]);

    $this->actingAs($user)->getJson('/api/v1/explorer?folder='.urlencode('اسناد'))
        ->assertOk()->assertJsonCount(2, 'data.data')
        ->assertJsonPath('data.folder.name', 'اسناد')
        ->assertJsonPath('data.folder.parent', 'اصلی')
        ->assertJsonPath('data.data.0.name', 'فرزند')
        ->assertJsonPath('data.data.1.name', 'گزارش.txt');
});

test('foreign, deleted and missing folders return 404', function (string $kind) {
    $user = User::factory()->create();
    if ($kind !== 'missing') {
        $folder = $kind === 'foreign'
            ? Folder::factory()->create(['name' => 'Secret'])
            : Folder::factory()->for($user)->create(['name' => 'Secret']);
        if ($kind === 'deleted') {
            $folder->delete();
        }
    }

    $this->actingAs($user)->getJson('/api/v1/explorer?folder=Secret')->assertNotFound();
})->with(['foreign', 'deleted', 'missing']);

test('pagination combines both types and sorts folders first', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Alpha']);
    Folder::factory()->for($user)->create(['name' => 'Beta']);
    File::factory()->for($user)->create(['name' => 'A.txt']);
    File::factory()->for($user)->create(['name' => 'B.txt']);

    $response = $this->actingAs($user)->getJson('/api/v1/explorer?per_page=3&page=1')
        ->assertOk()->assertJsonCount(3, 'data.data')
        ->assertJsonPath('data.data.0.name', 'Alpha')
        ->assertJsonPath('data.data.1.name', 'Beta')
        ->assertJsonPath('data.data.2.name', 'A.txt')
        ->assertJsonPath('data.meta.total', 4)
        ->assertJsonPath('data.meta.last_page', 2);
    expect($response->json('data.links.next'))->toContain('per_page=3')->toContain('page=2');

    $this->getJson('/api/v1/explorer?per_page=3&page=2')
        ->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.name', 'B.txt');
});

test('search filters both types only within the current folder', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Parent']);
    Folder::factory()->for($user)->create(['name' => 'Report-folder', 'parent_id' => $folder->id]);
    File::factory()->for($user)->create(['name' => 'Report.txt', 'folder_id' => $folder->id]);
    File::factory()->for($user)->create(['name' => 'Report-root.txt']);
    File::factory()->create(['name' => 'Report-other.txt', 'folder_id' => $folder->id]);

    $response = $this->actingAs($user)->getJson('/api/v1/explorer?folder=Parent&search=Report&per_page=1')
        ->assertOk()->assertJsonPath('data.meta.total', 2)
        ->assertJsonPath('data.data.0.type', 'folder');
    expect($response->json('data.links.next'))->toContain('folder=Parent')->toContain('search=Report');

    $this->getJson('/api/v1/explorer?folder=Parent&search=Report&per_page=1&page=2')
        ->assertOk()->assertJsonPath('data.data.0.name', 'Report.txt');
});

test('search treats wildcard characters literally', function () {
    $user = User::factory()->create();
    File::factory()->for($user)->create(['name' => 'note.txt']);

    $this->actingAs($user)->getJson('/api/v1/explorer?search=%25')
        ->assertOk()->assertJsonCount(0, 'data.data')->assertJsonPath('data.meta.total', 0);
});

test('search matches literal wildcard characters in folder and file names', function (string $character) {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'folder'.$character.'match']);
    File::factory()->for($user)->create(['name' => 'file'.$character.'match.txt']);
    File::factory()->for($user)->create(['name' => 'file-other-match.txt']);

    $this->actingAs($user)->getJson('/api/v1/explorer?'.http_build_query(['search' => $character]))
        ->assertOk()
        ->assertJsonCount(2, 'data.data')
        ->assertJsonPath('data.folder', null)
        ->assertJsonPath('data.meta.total', 2)
        ->assertJsonPath('data.data.0.type', 'folder')
        ->assertJsonPath('data.data.1.type', 'file');
})->with(['%', '_', '!']);

test('explorer rejects invalid query parameters', function (array $parameters, string $field) {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/v1/explorer?'.http_build_query($parameters))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'page' => [['page' => 0], 'page'],
    'page size' => [['per_page' => 101], 'per_page'],
    'folder' => [['folder' => ['invalid']], 'folder'],
    'search' => [['search' => ['invalid']], 'search'],
]);
