<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\AuthenticatedSessionController;
use Modules\Identity\Http\Controllers\EmailVerificationNotificationController;
use Modules\Identity\Http\Controllers\GoogleAuthController;
use Modules\Identity\Http\Controllers\NewPasswordController;
use Modules\Identity\Http\Controllers\PasswordResetLinkController;
use Modules\Identity\Http\Controllers\RegisteredUserController;
use Modules\Identity\Http\Controllers\VerifyEmailController;

Route::middleware('guest')->group(function () {
    // User Authentication Routes
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store']);
    Route::post('/reset-password', [NewPasswordController::class, 'store']);

    // OAuth Routes
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
});

Route::middleware('auth')->group(function () {
    // User Email Verification
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware(['throttle:6,1']);

    // User Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
});
