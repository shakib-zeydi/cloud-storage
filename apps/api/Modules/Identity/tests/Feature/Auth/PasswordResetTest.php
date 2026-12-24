<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\Identity\Mail\QueuedResetPassword;
use Modules\Identity\Models\User;

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, QueuedResetPassword::class);
});

test('password reset notification uses the identity email view and frontend link', function () {
    $user = User::factory()->create(['email' => 'person@example.com']);
    $mail = (new QueuedResetPassword('test-token'))->toMail($user);

    expect($mail->view)->toBe('identity::emails.auth')
        ->and($mail->viewData['actionUrl'])->toBe(config('app.frontend_url').'/password-reset/test-token?email=person@example.com');

    expect(view($mail->view, $mail->viewData)->render())->toContain('test-token');
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, QueuedResetPassword::class, function (object $notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertStatus(200);

        expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();

        return true;
    });
});
