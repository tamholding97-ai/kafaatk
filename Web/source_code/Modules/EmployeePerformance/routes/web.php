<?php

use Illuminate\Support\Facades\Route;
use Modules\EmployeePerformance\Http\Controllers\EmployeePerformanceController;

Route::middleware(['auth'])->group(function () {
    Route::controller(EmployeePerformanceController::class)->prefix('employee-performance')->group(function () {
        Route::get('/', 'index')->name('employee-performance.index')->middleware('PermissionCheck:performance_read');
        Route::get('/create', 'create')->name('employee-performance.create')->middleware('PermissionCheck:performance_create');
        Route::post('/store', 'store')->name('employee-performance.store')->middleware('PermissionCheck:performance_create');
        Route::get('/edit/{id}', 'edit')->name('employee-performance.edit')->middleware('PermissionCheck:performance_update');
        Route::put('/update/{id}', 'update')->name('employee-performance.update')->middleware('PermissionCheck:performance_update');
        Route::get('/delete/{id}', 'destroy')->name('employee-performance.destroy')->middleware('PermissionCheck:performance_delete');
    });
});
