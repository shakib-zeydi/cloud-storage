<?php

use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Identity\Mail\QueuedVerifyEmail;
use Modules\Identity\Models\User;

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(config('app.frontend_url').'/dashboard?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('invalid verification signatures log request diagnostics without the link', function () {
    $user = User::factory()->unverified()->create();

    Log::shouldReceive('info')->once()->with('Email verification request diagnostics', Mockery::on(
        fn (array $context) => array_keys($context) === [
            'scheme', 'host', 'forwarded_proto', 'forwarded_host', 'remote_addr',
        ] && $context['scheme'] === 'http' && $context['host'] === 'example.test'
    ));

    $this->actingAs($user)
        ->get('http://example.test/verify-email/'.$user->id.'/hash?signature=invalid')
        ->assertForbidden();
});

test('verified users receive a json response without another verification email', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/email/verification-notification')
        ->assertOk()->assertJsonPath('success', true);

    Notification::assertNotSentTo($user, QueuedVerifyEmail::class);
});

test('verification notification uses the identity email view and signed route', function () {
    $user = User::factory()->unverified()->create();
    $mail = (new QueuedVerifyEmail)->toMail($user);

    expect($mail->view)->toBe('identity::emails.auth')
        ->and($mail->viewData['actionUrl'])->toContain('/verify-email/'.$user->id.'/')
        ->toContain('signature=');

    expect(view($mail->view, $mail->viewData)->render())->toContain('signature=');
});
