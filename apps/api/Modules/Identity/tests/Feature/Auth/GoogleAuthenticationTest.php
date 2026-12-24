<?php

use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Modules\Identity\Models\User;

function mockGoogleUser(array $attributes = []): void
{
    $googleUser = GoogleUser::fake(array_merge([
        'id' => 'google-123',
        'email' => 'person@gmail.com',
        'email_verified' => true,
    ], $attributes));

    Socialite::shouldReceive('driver->user')->once()->andReturn($googleUser);
}

test('google login creates a verified account and authenticates it', function () {
    mockGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect('http://localhost:3000/dashboard');

    $user = User::where('email', 'person@gmail.com')->firstOrFail();
    expect($user->google_id)->toBe('google-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->quota_bytes)->toBe(1024 ** 3);
    $this->assertAuthenticatedAs($user);
});

test('google login connects an existing gmail account', function () {
    $user = User::factory()->unverified()->create(['email' => 'person@gmail.com']);
    mockGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect('http://localhost:3000/dashboard');

    expect($user->fresh()->google_id)->toBe('google-123')
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('google login rejects an unverified email', function () {
    mockGoogleUser(['email_verified' => false]);

    $this->get('/auth/google/callback')->assertRedirect('http://localhost:3000/login?google_error=failed');
    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('google login rejects an existing account with a non authoritative email', function () {
    User::factory()->create(['email' => 'person@example.com']);
    mockGoogleUser(['email' => 'person@example.com']);

    $this->get('/auth/google/callback')->assertRedirect('http://localhost:3000/login?google_error=account');
    $this->assertGuest();
});

test('google login handles a rejected authorization', function () {
    Socialite::shouldReceive('driver->user')->once()->andThrow(new RuntimeException('Authorization rejected'));

    $this->get('/auth/google/callback')->assertRedirect('http://localhost:3000/login?google_error=failed');
    $this->assertGuest();
});
