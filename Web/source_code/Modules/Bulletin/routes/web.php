<?php

use Illuminate\Support\Facades\Route;
use Modules\Bulletin\Http\Controllers\BulletinController;

Route::middleware(['auth'])->group(function () {
    Route::controller(BulletinController::class)->prefix('bulletins')->group(function () {
        Route::get('/', 'index')->name('bulletins.index')->middleware('PermissionCheck:bulletin_read');
        Route::get('/create', 'create')->name('bulletins.create')->middleware('PermissionCheck:bulletin_create');
        Route::post('/', 'store')->name('bulletins.store')->middleware('PermissionCheck:bulletin_create');
        Route::get('/{id}/edit', 'edit')->name('bulletins.edit')->middleware('PermissionCheck:bulletin_update');
        Route::put('/{id}', 'update')->name('bulletins.update')->middleware('PermissionCheck:bulletin_update');
        Route::get('/delete/{id}', 'destroy')->name('bulletins.destroy')->middleware('PermissionCheck:bulletin_delete');
    });
});
