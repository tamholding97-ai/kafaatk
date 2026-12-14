<?php

use App\Http\Controllers\Attendance\DutyScheduleController;
use App\Http\Controllers\Attendance\WeekendsController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\Leave\LeaveAssignController;
use App\Http\Controllers\Leave\LeaveTypeController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('hrm-setup')->group(function () {
    // Department
    Route::controller(DepartmentController::class)->prefix('department')->name('department.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:department_read');
        Route::post('update/{department}', 'update')->name('update')->middleware(['PermissionCheck:department_update', 'IsDemoMode']);
        Route::post('store', 'store')->name('store')->middleware('PermissionCheck:department_create');
        Route::get('delete/{department}', 'delete')->name('delete')->middleware(['PermissionCheck:department_delete', 'IsDemoMode']);
    });

    // Designation
    Route::controller(DesignationController::class)->prefix('designation')->name('designation.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:designation_read');
        Route::post('store', 'store')->name('store')->middleware('PermissionCheck:designation_create');
        Route::post('update/{designation}', 'update')->name('update')->middleware(['PermissionCheck:designation_update', 'IsDemoMode']);
        Route::get('delete/{designation}', 'delete')->name('delete')->middleware(['PermissionCheck:designation_delete', 'IsDemoMode']);
    });

    // Roles
    Route::controller(RoleController::class)->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:role_read');
        Route::get('create', 'create')->name('create')->middleware('PermissionCheck:role_create');
        Route::post('store', 'store')->name('store')->middleware('PermissionCheck:role_create');
        Route::get('show/{role}', 'show')->name('show')->middleware('PermissionCheck:role_read');
        Route::get('edit/{role}', 'edit')->name('edit')->middleware('PermissionCheck:role_update');
        Route::patch('update/{role}', 'update')->name('update')->middleware(['PermissionCheck:role_update', 'IsDemoMode']);
        Route::get('delete/{role}', 'destroy')->name('destroy')->middleware(['PermissionCheck:role_delete', 'IsDemoMode']);
    });

    // Branch
    Route::controller(BranchController::class)->prefix('branches')->name('branches.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:branch_read');
        Route::get('create', 'create')->name('create')->middleware('PermissionCheck:branch_create');
        Route::post('store', 'store')->name('store')->middleware('PermissionCheck:branch_create');
        Route::get('show/{id}', 'show')->name('show')->middleware('PermissionCheck:branch_read');
        Route::get('edit/{id}', 'edit')->name('edit')->middleware('PermissionCheck:branch_update');
        Route::put('update/{id}', 'update')->name('update')->middleware('PermissionCheck:branch_update');
        Route::get('delete/{id}', 'destroy')->name('destroy')->middleware(['PermissionCheck:branch_delete', 'IsDemoMode']);
        Route::get('/switch/{id}', 'changeBranch')->name('switch')->middleware('PermissionCheck:branch_read');
    });

    // weekend setup start
    Route::prefix('weekend/setup')->controller(WeekendsController::class)->group(function () {
        Route::get('/', 'index')->name('weekendSetup.index')->middleware('PermissionCheck:weekend_read');
        Route::get('show/{weekend}', 'show')->name('weekendSetup.show')->middleware('PermissionCheck:weekend_read');
        Route::post('update/{id}', 'update')->name('weekendSetup.update')->middleware('PermissionCheck:weekend_update');
    });

    // Holiday
    Route::controller(HolidayController::class)->prefix('holiday')->group(function () {
        Route::get('/', 'index')->name('holiday.index')->middleware('PermissionCheck:holiday_read');
        Route::post('/store', 'store')->name('holiday.store')->middleware('PermissionCheck:holiday_create');
        Route::put('/update/{holiday}', 'update')->name('holiday.update')->middleware(['PermissionCheck:holiday_update', 'IsDemoMode']);
        Route::get('/delete/{holiday}', 'destroy')->name('holiday.destroy')->middleware(['PermissionCheck:holiday_delete', 'IsDemoMode']);
    });

    // duty schedule start
    Route::controller(DutyScheduleController::class)->prefix('duty/schedule')->group(function () {
        Route::get('/', 'index')->name('dutySchedule.index')->middleware('PermissionCheck:schedule_read');
        Route::get('create', 'create')->name('dutySchedule.create')->middleware('PermissionCheck:schedule_create');
        Route::post('store', 'store')->name('dutySchedule.store')->middleware('PermissionCheck:schedule_create');
        Route::get('edit/{id}', 'edit')->name('dutySchedule.edit')->middleware('PermissionCheck:schedule_update');
        Route::put('update/{id}', 'update')->name('dutySchedule.update')->middleware(['PermissionCheck:schedule_update', 'IsDemoMode']);
        Route::get('delete/{id}', 'delete')->name('dutySchedule.delete')->middleware(['PermissionCheck:schedule_delete', 'IsDemoMode']);
    });

    Route::prefix('leave')->group(function () {
        // Leave Type
        Route::controller(LeaveTypeController::class)->prefix('type')->group(function () {
            Route::get('/', 'index')->name('leave.type.index')->middleware('PermissionCheck:leave_type_read');
            Route::post('/store', 'store')->name('leave.type.store')->middleware('PermissionCheck:leave_type_create');
            Route::put('/update/{leaveType}', 'update')->name('leave.type.update')->middleware(['PermissionCheck:leave_type_update', 'IsDemoMode']);
            Route::get('/delete/{leaveType}', 'destroy')->name('leave.type.destroy')->middleware(['PermissionCheck:leave_type_delete', 'IsDemoMode']);
        });

        // Leave Assign
        Route::controller(LeaveAssignController::class)->prefix('assign')->group(function () {
            Route::get('/', 'index')->name('leave.assign.index')->middleware('PermissionCheck:leave_assign_read');
            Route::post('/store', 'store')->name('leave.assign.store')->middleware('PermissionCheck:leave_assign_create');
            Route::put('/update/{leaveAssign}', 'update')->name('leave.assign.update')->middleware(['PermissionCheck:leave_assign_update', 'IsDemoMode']);
            Route::get('/delete/{id}', 'destroy')->name('leave.assign.destroy')->middleware(['PermissionCheck:leave_assign_delete', 'IsDemoMode']);
        });
    });
});
