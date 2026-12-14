<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\NotificationController;

Route::middleware('auth')->controller(NotificationController::class)->group(function () {
    Route::prefix('notifications')->as('notification.')->group(function () {
        Route::get('index', 'index')->name('index');
        Route::post('read/{id}', 'readNotification')->name('read');
        Route::get('show/{id}', 'show')->name('show');
    });

    Route::post('subscribe-to-topic', 'subscribeToTopic')->name('subscribe.to.topic');

    Route::get('send-test-notification', 'sendTestNotification')->name('send.test.notification');
});
