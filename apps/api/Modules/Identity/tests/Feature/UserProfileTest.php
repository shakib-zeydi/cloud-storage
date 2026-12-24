<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\Identity\Mail\QueuedVerifyEmail;
use Modules\Identity\Models\User;

test('profile requires authentication', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
    $this->putJson('/api/v1/user', [])->assertUnauthorized();
});

test('profile reports storage usage from unrounded bytes', function () {
    $user = User::factory()->create([
        'quota_bytes' => 10 * 1024 ** 3,
        'quota_bytes_used' => 1024 ** 3 / 256,
    ]);

    $this->actingAs($user)->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.quota_bytes', 10 * 1024 ** 3)
        ->assertJsonPath('data.quota_bytes_used', 4 * 1024 ** 2)
        ->assertJsonPath('data.quota_gb', '10.00')
        ->assertJsonPath('data.quota_used_gb', '0.00')
        ->assertJsonPath('data.quota_percentage', 0.0390625);
});

test('profile handles an undefined or zero quota', function (?int $quota) {
    $user = User::factory()->create();
    $user->update(['quota_bytes' => $quota]);

    $this->actingAs($user)->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.quota_bytes', $quota)
        ->assertJsonPath('data.quota_gb', $quota === null ? null : '0.00')
        ->assertJsonPath('data.quota_percentage', null);
})->with([null, 0]);

test('profile returns formatted jalali dates', function () {
    $user = User::factory()->create([
        'email_verified_at' => '2024-03-20 12:30:00',
        'created_at' => '2024-03-20 12:30:00',
        'updated_at' => '2024-03-20 12:30:00',
    ]);

    $this->actingAs($user)->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email_verified_at', '1403-01-01 12:30:00')
        ->assertJsonPath('data.created_at', '1403-01-01 12:30:00')
        ->assertJsonPath('data.updated_at', '1403-01-01 12:30:00')
        ->assertJsonMissingPath('data.password');
});

test('changing email resets verification and sends a notification', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/user', [
        'name' => 'Updated Name',
        'email' => 'new@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        'current_password' => 'password',
    ])->assertOk()->assertJsonPath('success', true);

    $user->refresh();
    expect($user->email)->toBe('new@example.com')
        ->and($user->name)->toBe('Updated Name')
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('new-password', $user->password))->toBeTrue();
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

test('unchanged email and empty optional fields preserve account details', function () {
    Notification::fake();
    $user = User::factory()->create();
    $password = $user->password;
    $verifiedAt = $user->email_verified_at->toDateTimeString();

    $this->actingAs($user)->putJson('/api/v1/user', [
        'name' => 'Updated Name',
        'email' => $user->email,
        'password' => null,
    ])->assertOk();

    $user->refresh();
    expect($user->email_verified_at->toDateTimeString())->toBe($verifiedAt)
        ->and($user->password)->toBe($password);
    Notification::assertNothingSent();

    $this->actingAs($user)->putJson('/api/v1/user', [
        'name' => 'Updated Name',
        'email' => null,
    ])->assertOk();
    expect($user->fresh()->email)->toBe($user->email);
});

test('invalid profile changes are rejected without changing the account', function () {
    Notification::fake();
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/user', [
        'name' => 'Updated Name',
        'email' => $otherUser->email,
        'password' => 'short',
        'password_confirmation' => 'different',
        'current_password' => 'password',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);

    expect($user->fresh()->name)->toBe($user->name)
        ->and($user->fresh()->email)->toBe($user->email);
    Notification::assertNothingSent();
});

test('sensitive changes require the correct current password', function (array $changes, array $credentials) {
    Notification::fake();
    $user = User::factory()->create();
    $originalPassword = $user->password;
    $verifiedAt = $user->email_verified_at->toDateTimeString();

    $this->actingAs($user)->putJson('/api/v1/user', array_merge([
        'name' => 'Updated Name',
    ], $changes, $credentials))->assertUnprocessable()->assertJsonValidationErrors('current_password');

    $user->refresh();
    expect($user->name)->not->toBe('Updated Name')
        ->and($user->email)->not->toBe('new@example.com')
        ->and($user->password)->toBe($originalPassword)
        ->and($user->email_verified_at->toDateTimeString())->toBe($verifiedAt);
    Notification::assertNothingSent();
})->with([
    'email without password' => [['email' => 'new@example.com'], []],
    'email with wrong password' => [['email' => 'new@example.com'], ['current_password' => 'incorrect']],
    'password without current password' => [['password' => 'new-password', 'password_confirmation' => 'new-password'], []],
    'password with wrong current password' => [['password' => 'new-password', 'password_confirmation' => 'new-password'], ['current_password' => 'incorrect']],
]);

test('password can be changed with the correct current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/user', [
        'name' => $user->name,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        'current_password' => 'password',
    ])->assertOk();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});
