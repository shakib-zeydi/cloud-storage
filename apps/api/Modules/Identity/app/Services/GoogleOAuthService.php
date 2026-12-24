<?php

namespace Modules\Identity\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Modules\Identity\Models\User;
use Throwable;

class GoogleOAuthService
{
    public function frontend(): string
    {
        return rtrim(config('app.frontend_url', 'http://localhost:3000'), '/');
    }

    public function handleOAuthCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->loginError('failed');
        }

        if (!$googleUser instanceof GoogleUser) {
            return $this->loginError('failed');
        }

        $email = strtolower((string)$googleUser->getEmail());
        if (!$this->hasVerifiedIdentity($googleUser, $email)) {
            return $this->loginError('failed');
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            return $this->login($request, $user);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: $email,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Str::random(64),
                'google_id' => $googleUser->getId(),
            ]);

            return $this->login($request, $user);
        }

        if ($user->google_id || !$this->googleOwnsEmail($googleUser, $email)) {
            return $this->loginError('account');
        }

        $user->google_id = $googleUser->getId();
        $user->email_verified_at ??= now();
        $user->save();

        return $this->login($request, $user);
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->away($this->frontend() . '/dashboard');
    }

    private function hasVerifiedIdentity(GoogleUser $googleUser, string $email): bool
    {
        return $googleUser->getId() && filter_var($email, FILTER_VALIDATE_EMAIL) && ($googleUser->user['email_verified'] ?? false) === true;
    }

    private function googleOwnsEmail(GoogleUser $googleUser, string $email): bool
    {
        $hostedDomain = $googleUser->user['hd'] ?? null;
        return str_ends_with($email, '@gmail.com') || (is_string($hostedDomain) && strtolower($hostedDomain) === substr(strrchr($email, '@'), 1));
    }

    private function loginError(string $error): RedirectResponse
    {
        return redirect()->away($this->frontend() . '/login?google_error=' . $error);
    }
}
