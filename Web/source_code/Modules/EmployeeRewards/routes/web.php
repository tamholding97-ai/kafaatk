<?php

use Illuminate\Support\Facades\Route;
use Modules\EmployeeRewards\Http\Controllers\AwardController;
use Modules\EmployeeRewards\Http\Controllers\AwardTypeController;

Route::middleware(['auth'])->group(function () {
    Route::controller(AwardTypeController::class)->prefix('award/type')->group(function () {
        Route::any('/', 'index')->name('award_type.index')->middleware('PermissionCheck:award_type_read');
        Route::post('store', 'store')->name('award_type.store')->middleware('PermissionCheck:award_type_create');
        Route::put('update/{id}', 'update')->name('award_type.update')->middleware('PermissionCheck:award_type_update');
        Route::get('delete/{id}', 'delete')->name('award_type.delete')->middleware('PermissionCheck:award_type_delete');
    });

    Route::controller(AwardController::class)->prefix('award')->group(function () {
        Route::any('/', 'index')->name('award.index')->middleware('PermissionCheck:award_read');
        Route::get('/unseen-award', 'unseenAward')->name('award.unseen');
        Route::post('/seen-award', 'seenAward')->name('award.seen')->middleware('PermissionCheck:award_read');
        Route::get('create', 'create')->name('award.create')->middleware('PermissionCheck:award_create');
        Route::post('store', 'store')->name('award.store')->middleware('PermissionCheck:award_create');
        Route::get('edit/{id}', 'edit')->name('award.edit')->middleware('PermissionCheck:award_update');
        Route::put('update/{id}', 'update')->name('award.update')->middleware('PermissionCheck:award_update');
        Route::get('delete/{id}', 'delete')->name('award.delete')->middleware('PermissionCheck:award_delete');
        Route::get('view/{id}', 'view')->name('award.view')->middleware('PermissionCheck:award_read');
    });
});
