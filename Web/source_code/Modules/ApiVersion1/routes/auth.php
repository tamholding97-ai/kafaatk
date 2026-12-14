<?php

use Illuminate\Support\Facades\Route;
use Modules\ApiVersion1\Http\Controllers\Auth\LoginController;
use Modules\ApiVersion1\Http\Controllers\Auth\LogoutController;
use Modules\ApiVersion1\Http\Controllers\Auth\PasswordResetController;
use Modules\ApiVersion1\Http\Controllers\UserController;

Route::prefix('v1')->group(function () {
    Route::post('login', [LoginController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::controller(UserController::class)->group(function () {
            Route::get('profile-info', 'getProfileInfo');
            Route::post('update-profile-image', 'updateProfileImage');
        });

        Route::post('change-password', [PasswordResetController::class, 'changePassword']);
        Route::post('logout', [LogoutController::class, 'logoutCurrent'])->name('logout');
        Route::post('logout-all', [LogoutController::class, 'logoutAll']);
    });

    Route::post('forgot-password', [PasswordResetController::class, 'sendResetEmail'])->name('forgot-password');
    Route::post('reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('signed')->name('reset-password');
});
