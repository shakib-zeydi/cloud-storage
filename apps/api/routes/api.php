<?php

use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        // User profile
        Route::get('user', [UserController::class, 'show']);
        Route::put('user', [UserController::class, 'update']);
    });
});
