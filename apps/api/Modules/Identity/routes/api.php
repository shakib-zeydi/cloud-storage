<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\Api\V1\UserController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    // User profile
    Route::get('user', [UserController::class, 'show']);
    Route::put('user', [UserController::class, 'update']);
});
