<?php

use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;

test('folder endpoints require authentication and email verification', function () {
    $this->getJson('/api/v1/folders')->assertUnauthorized();

    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->getJson('/api/v1/folders')->assertStatus(409);
});

test('a user can create and view folders by name', function () {
    $user = User::factory()->create();
    $parent = Folder::factory()->for($user)->create(['name' => 'Parent']);

    $this->actingAs($user)->postJson('/api/v1/folders', ['name' => 'Child', 'parent_id' => $parent->id])->assertCreated();
    $this->assertDatabaseHas('folders', ['name' => 'Child', 'parent_id' => $parent->id, 'user_id' => $user->id]);
    $this->getJson('/api/v1/folders/Child')->assertOk()->assertJsonPath('data.name', 'Child');
});

test('other users cannot access or modify a folder by name', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->create(['name' => 'Private']);

    $this->actingAs($user)->getJson('/api/v1/folders/Private')->assertNotFound();
    $this->putJson('/api/v1/folders/Private', ['name' => 'Renamed'])->assertNotFound();
    $this->deleteJson('/api/v1/folders/Private')->assertNotFound();
    $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'Private', 'deleted_at' => null]);
});

test('folder listing only includes the current user folders', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Visible']);
    Folder::factory()->create(['name' => 'Private']);

    $this->actingAs($user)->getJson('/api/v1/folders')
        ->assertOk()->assertJsonPath('success', true)->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.name', 'Visible');
});

test('folder listing searches the current user folders and paginates matches', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'اسناد-الف']);
    Folder::factory()->for($user)->create(['name' => 'اسناد-ب']);
    Folder::factory()->for($user)->create(['name' => 'تصاویر']);
    Folder::factory()->create(['name' => 'اسناد-دیگری']);

    $response = $this->actingAs($user)->getJson('/api/v1/folders?search='.urlencode('اسناد').'&per_page=1&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.name', 'اسناد-ب')
        ->assertJsonPath('data.meta.current_page', 2)
        ->assertJsonPath('data.meta.per_page', 1)
        ->assertJsonPath('data.meta.total', 2)
        ->assertJsonPath('data.meta.last_page', 2)
        ->assertJsonPath('data.links.next', null);

    expect($response->json('data.links.prev'))->toContain('search='.urlencode('اسناد'))
        ->toContain('per_page=1');
});

test('folder search treats wildcard characters as literal text', function (string $search) {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Documents']);

    $this->actingAs($user)->getJson('/api/v1/folders?'.http_build_query(['search' => $search]))
        ->assertOk()->assertJsonCount(0, 'data.data')->assertJsonPath('data.meta.total', 0);
})->with(['%', '_', '!']);

test('folder pagination rejects invalid parameters', function (array $parameters, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/folders?'.http_build_query($parameters))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'zero page' => [['page' => 0], 'page'],
    'zero page size' => [['per_page' => 0], 'per_page'],
    'oversized page' => [['per_page' => 101], 'per_page'],
    'array search' => [['search' => ['test']], 'search'],
]);

test('folder names must be globally unique', function () {
    $user = User::factory()->create();
    Folder::factory()->create(['name' => 'Documents']);

    $this->actingAs($user)->postJson('/api/v1/folders', ['name' => 'Documents'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
});

test('parents must be active folders belonging to the user', function (bool $deleted) {
    $user = User::factory()->create();
    $parent = $deleted
        ? Folder::factory()->for($user)->create()
        : Folder::factory()->create();
    if ($deleted) {
        $parent->delete();
    }
    $folder = Folder::factory()->for($user)->create(['name' => 'Mine']);

    $this->actingAs($user)->postJson('/api/v1/folders', ['name' => 'New', 'parent_id' => $parent->id])
        ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $this->putJson('/api/v1/folders/Mine', ['name' => 'Mine', 'parent_id' => $parent->id])
        ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    expect($folder->fresh()->parent_id)->toBeNull();
})->with(['another user' => false, 'deleted' => true]);

test('a folder cannot be moved inside itself or its descendant', function (bool $self) {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Root']);
    $child = Folder::factory()->for($user)->create(['parent_id' => $folder->id]);
    $descendant = Folder::factory()->for($user)->create(['parent_id' => $child->id]);

    $this->actingAs($user)->putJson('/api/v1/folders/Root', [
        'name' => 'Root', 'parent_id' => $self ? $folder->id : $descendant->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    expect($folder->fresh()->parent_id)->toBeNull();
})->with(['itself' => true, 'descendant' => false]);

test('folders can be renamed and moved to root', function () {
    $user = User::factory()->create();
    $parent = Folder::factory()->for($user)->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Before', 'parent_id' => $parent->id]);

    $this->actingAs($user)->putJson('/api/v1/folders/Before', ['name' => 'After', 'parent_id' => null])->assertOk();
    $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'After', 'parent_id' => null]);
    $this->getJson('/api/v1/folders/After')->assertOk();
});

test('nonempty folders cannot be deleted', function (string $content) {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Nonempty']);
    if (in_array($content, ['folder', 'trashed folder'])) {
        $item = Folder::factory()->for($user)->create(['parent_id' => $folder->id]);
    } else {
        $item = File::factory()->for($user)->create(['folder_id' => $folder->id]);
    }
    if (in_array($content, ['trashed folder', 'trashed file'])) {
        $item->delete();
    }

    $this->actingAs($user)->deleteJson('/api/v1/folders/Nonempty')->assertUnprocessable();
    $this->assertDatabaseHas('folders', ['id' => $folder->id, 'deleted_at' => null]);
})->with(['folder', 'file', 'trashed folder', 'trashed file']);

test('empty folders are soft deleted and their names remain reserved', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Reserved']);

    $this->actingAs($user)->deleteJson('/api/v1/folders/Reserved')->assertOk();
    $this->assertSoftDeleted($folder);
    $this->postJson('/api/v1/folders', ['name' => 'Reserved'])->assertUnprocessable()->assertJsonValidationErrors('name');
});
