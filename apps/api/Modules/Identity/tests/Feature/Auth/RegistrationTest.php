<?php

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Mail\QueuedVerifyEmail;

test('new users can register', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    Notification::assertSentToTimes(auth()->user(), QueuedVerifyEmail::class);
    $response->assertCreated()->assertJsonPath('success', true);
    expect(auth()->user()->fresh()->quota_bytes)->toBe(1024 ** 3)
        ->and(auth()->user()->fresh()->quota_bytes_used)->toBe(0);

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.quota_gb', '1.00')
        ->assertJsonPath('data.quota_used_gb', '0.00')
        ->assertJsonPath('data.quota_percentage', 0);
});
