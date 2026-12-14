<?php

use App\Http\Controllers\DutyCalendarController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::prefix('users')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('user.index')->middleware('PermissionCheck:employee_list_read');
        Route::get('form', 'create')->name('user.form')->middleware('PermissionCheck:user_create');
        Route::post('store/employee-setup', 'storeEmployeeSetup')->name('user.store.employee_setup')->middleware('PermissionCheck:user_create');
        Route::post('store/personal-info', 'storePersonalInfo')->name('user.store.personal_info')->middleware('PermissionCheck:user_create');
        Route::post('store/official-setup', 'storeOfficialSetup')->name('user.store.official_setup')->middleware('PermissionCheck:user_create');
        Route::post('store/personal-document', 'storePersonalDocument')->name('user.store.personal_document')->middleware('PermissionCheck:user_create');
        Route::post('store/salary-configuration', 'storeSalaryConfiguration')->name('user.store.salary_configuration')->middleware('PermissionCheck:user_create');
        Route::put('update/employee-setup/{id}', 'updateEmployeeSetup')->name('user.update.employee_setup')->middleware('PermissionCheck:user_update');

        // Partial option create route
        Route::post('create/department', 'createDepartment')->name('user.department.create')->middleware('PermissionCheck:user_create');
        Route::post('create/designation', 'createDesignation')->name('user.designation.create')->middleware('PermissionCheck:user_create');
        Route::post('create/duty-schedule', 'createDutySchedule')->name('user.duty_schedule.create')->middleware('PermissionCheck:user_create');

        Route::get('delete/{user}', 'delete')->name('user.delete')->middleware(['PermissionCheck:user_delete', 'IsDemoMode']);
        Route::get('trashed', 'trashed')->name('user.trashed')->middleware('PermissionCheck:user_delete');
        Route::get('delete-permanently/{id}', 'deletePermanently')->name('user.delete-permanently')->middleware(['PermissionCheck:user_permanent_delete', 'IsDemoMode']);
        Route::get('restore/{id}', 'restore')->name('user.restore')->middleware('PermissionCheck:user_restore');
        Route::post('delete-data', 'deleteData')->name('user.delete_data')->middleware(['PermissionCheck:user_delete', 'IsDemoMode']);
        Route::post('change-password', 'changePassword')->name('user.changePassword')->middleware(['PermissionCheck:password_update', 'IsDemoMode']);

        // Permissions
        Route::get('permission/{id}', 'permissionEdit')->name('user.permission_edit.profile')->middleware('PermissionCheck:user_permission_update');
        Route::patch('permission/update/{user}', 'permissionUpdate')->name('user.permission_update')->middleware(['PermissionCheck:user_permission_update', 'IsDemoMode']);
        Route::get('/send-reset-mail/{id}', 'sendResetMail')->name('user.sendResetMail')->middleware(['PermissionCheck:password_reset_mail', 'IsDemoMode']);
        Route::get('/profile', 'profile')->name('user.profile');
        Route::get('/payslip/{id}', 'payslip')->name('user.payslip');
    });

    Route::controller(DutyCalendarController::class)->prefix('duty/calendars')->group(function () {
        Route::get('/event', 'calendarEvent')->name('duty.calendar.event')->middleware('PermissionCheck:duty_calendar_read');
    });
});
