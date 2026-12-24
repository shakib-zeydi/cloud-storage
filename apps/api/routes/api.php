<?php

use App\Http\Controllers\Api\V1\ExplorerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\FolderController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        // User profile
        Route::get('user', [UserController::class, 'show']);
        Route::put('user', [UserController::class, 'update']);

        Route::middleware('verified')->group(function () {
            // Dashboard analytics
            Route::get('dashboard', DashboardController::class);

            // Folders management
            Route::apiResource('folders', FolderController::class);

            // Explorer data
            Route::get('explorer', [ExplorerController::class, 'index']);

            // Files management
            Route::post('files', [FileController::class, 'store']);
            Route::get('files/{file}', [FileController::class, 'show'])->whereNumber('file');
            Route::get('files/{file}/download', [FileController::class, 'download'])->whereNumber('file');
            Route::match(['put', 'patch'], 'files/{file}', [FileController::class, 'update'])->whereNumber('file');
            Route::delete('files/{file}', [FileController::class, 'destroy'])->whereNumber('file');
            Route::get('files/trash', [FileController::class, 'trash']);
            Route::post('files/{file}/restore', [FileController::class, 'restore'])->whereNumber('file');
            Route::delete('files/{file}/permanent', [FileController::class, 'forceDestroy'])->whereNumber('file');
        });
    });
});
