<?php

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertCreated()->assertJsonPath('success', true);
    expect(auth()->user()->fresh()->quota_bytes)->toBe(5 * 1024 ** 3)
        ->and(auth()->user()->fresh()->quota_bytes_used)->toBe(0);

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.quota_gb', '5.00')
        ->assertJsonPath('data.quota_used_gb', '0.00')
        ->assertJsonPath('data.quota_percentage', 0);
});
