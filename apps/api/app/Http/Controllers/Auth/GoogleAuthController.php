<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $frontend = rtrim(config('app.frontend_url', 'http://localhost:3000'), '/');

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->away($frontend.'/login?google_error=failed');
        }

        $email = strtolower((string) $googleUser->getEmail());
        if (! $googleUser->getId() || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ($googleUser->user['email_verified'] ?? false) !== true) {
            return redirect()->away($frontend.'/login?google_error=failed');
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $user = User::where('email', $email)->first();
            $hostedDomain = $googleUser->user['hd'] ?? null;
            $isGoogleHostedEmail = is_string($hostedDomain) && strtolower($hostedDomain) === substr(strrchr($email, '@'), 1);
            if ($user && ($user->google_id || (! str_ends_with($email, '@gmail.com') && ! $isGoogleHostedEmail))) {
                return redirect()->away($frontend.'/login?google_error=account');
            }

            if (! $user) {
                $user = new User;
                $user->name = $googleUser->getName() ?: $email;
                $user->email = $email;
                $user->password = Str::random(64);
                $user->quota_bytes = 5 * 1024 ** 3;
            }

            $user->google_id = $googleUser->getId();
            $user->email_verified_at ??= now();
            $user->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->away($frontend.'/dashboard');
    }
}
