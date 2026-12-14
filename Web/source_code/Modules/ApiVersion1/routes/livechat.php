<?php

use Illuminate\Support\Facades\Route;
use Modules\ApiVersion1\Http\Controllers\LiveChatController;

Route::prefix('v1/livechat')->middleware('auth:sanctum')->controller(LiveChatController::class)->group(function () {
    Route::get('/get-users', 'getUsers');
    Route::get('/user-details', 'userDetails');
    Route::get('/user-messages', 'userMessages');
    Route::post('/update-active-status', 'updateActiveStatus');

    Route::get('/search', 'search');
    Route::post('/send-message', 'send');
    Route::post('/seen-message', 'seen');

    Route::get('/favorite-users', 'favoriteUsers');
    Route::post('/make-favorite', 'makeFavorite');

    Route::get('/pusher-config', 'pusherConfig');
    Route::post('/shared', 'sharedPhotos');

    Route::post('broadcasting/auth', 'broadcastingAuth');
});
