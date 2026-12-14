<?php

use App\Http\Controllers\BasicPayrollController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'payrolls', 'middleware' => 'auth', 'controller' => BasicPayrollController::class], function () {
    Route::name('payrolls.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:payroll_read');
        Route::get('/create', 'create')->name('create')->middleware('PermissionCheck:payroll_create');
        Route::post('/store', 'store')->name('store')->middleware('PermissionCheck:payroll_create');
        Route::get('/detail/{id}', 'detail')->name('detail')->middleware('PermissionCheck:payroll_read');
        Route::get('/edit/{id}', 'edit')->name('edit')->middleware('PermissionCheck:payroll_update');
        Route::put('/update/{id}', 'update')->name('update')->middleware('PermissionCheck:payroll_update');
        Route::get('/delete/{id}', 'destroy')->name('destroy')->middleware('PermissionCheck:payroll_delete');

        Route::get('payslip-adjustment/{id}', 'payslipAdjustment')->name('payslip-adjustment')->middleware('PermissionCheck:payroll_update');
        Route::put('payslip-addition/{id}', 'payslipAddition')->name('payslip-addition')->middleware('PermissionCheck:payroll_update');
        Route::put('payslip-deduction/{id}', 'payslipDeduction')->name('payslip-deduction')->middleware('PermissionCheck:payroll_update');

        // Print
        Route::get('payslip/detail/{id}', 'payslipDetail')->name('payslip.detail')->middleware('PermissionCheck:payroll_read');
        Route::get('print/payslip/{id}', 'printPayslip')->name('print.payslip')->middleware('PermissionCheck:payroll_read');

        // Download
        Route::get('download/payslip/{id}', 'downloadPayslip')->name('download.payslip')->middleware('PermissionCheck:payroll_read');
    });
});
