<?php

use Illuminate\Support\Facades\Route;
use Modules\ApiVersion1\Http\Controllers\AttendanceController;
use Modules\ApiVersion1\Http\Controllers\CommonOptionsController;
use Modules\ApiVersion1\Http\Controllers\ConfigController;
use Modules\ApiVersion1\Http\Controllers\DashboardController;
use Modules\ApiVersion1\Http\Controllers\DeviceTokenController;
use Modules\ApiVersion1\Http\Controllers\EmployeeDirectoryController;
use Modules\ApiVersion1\Http\Controllers\HandsfreeController;
use Modules\ApiVersion1\Http\Controllers\LeaveRequestController;
use Modules\ApiVersion1\Http\Controllers\NoticeController;
use Modules\ApiVersion1\Http\Controllers\NotificationController;
use Modules\ApiVersion1\Http\Controllers\NotificationPreferenceController;
use Modules\ApiVersion1\Http\Controllers\ReportController;

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    /*
     * Server-authoritative UTC, for clients that cannot establish a trusted
     * clock of their own.
     *
     * The browser client has no NTP available (NTP is UDP; a browser cannot
     * open one) and no Android uptime channel, so TrustedTimeService there
     * would otherwise fall back to the device wall clock. It anchors on this
     * instead, then advances the anchor with a monotonic timer, so a user
     * changing their system clock mid-session cannot shift a queued punch.
     *
     * Authenticated on purpose: it is only needed after sign-in, and leaving
     * it public would add an unauthenticated endpoint on every tenant host
     * for no gain.
     */
    Route::get('/server-time', function () {
        return successResponse('Server time', [
            'utc' => now()->utc()->toIso8601String(),
            'epoch_ms' => (int) round(microtime(true) * 1000),
        ]);
    });

    Route::get('/dashboard', [DashboardController::class, 'statistic']);
    Route::get('/configuration', [ConfigController::class, 'configuration']);
    Route::get('/notices', [NoticeController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notification/seen/{id}', [NotificationController::class, 'seen']);

    /*
     * Push device registration.
     *
     * Inside the authenticated, tenant-scoped group on purpose: the row is
     * written to the caller's OWN workspace database, which is what keeps
     * "notify user 5" unambiguous when every workspace has a user 5.
     */
    Route::post('/device-token', [DeviceTokenController::class, 'store']);
    Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);

    // Which notification categories this employee wants pushed.
    Route::get('/notification-preferences', [NotificationPreferenceController::class, 'index']);
    Route::post('/notification-preferences', [NotificationPreferenceController::class, 'update']);

    Route::prefix('attendance')->controller(AttendanceController::class)->group(function () {
        Route::get('/index', 'index');
        Route::post('/checkin', 'checkin');
        Route::post('/checkout', 'checkout');
        Route::post('/break-start', 'breakStart');
        Route::post('/break-end', 'breakEnd');
    });

    Route::prefix('leave-request')->controller(LeaveRequestController::class)->group(function () {
        Route::get('/index', 'index');
        Route::post('/store', 'store');
        Route::get('/history', 'requesthistory');
        Route::get('/details/{id}', 'requestDetails');
    });

    // Common options routes
    Route::controller(CommonOptionsController::class)->group(function () {
        Route::get('users', 'users');
        Route::get('departments', 'departments');
        Route::get('designations', 'designations');
        Route::get('roles', 'roles');
        Route::get('leave-types', 'leaveTypes');
        Route::get('assigned-leaves', 'assignedLeaves');
        Route::get('holidays', 'holidays');
        Route::prefix('pages')->group(function () {
            Route::get('privacy-policy', 'privacyPolicyContent');
            Route::get('terms-conditions', 'termsConditionContent');
            Route::get('247-support', 'supportContent');
        });
    });

    Route::prefix('employee-directorie')->controller(EmployeeDirectoryController::class)->group(function () {
        Route::get('/', 'index');
    });

    Route::controller(ReportController::class)->group(function () {
        Route::get('attendance/daily-reports', 'dailyAttendanceReport');
        Route::get('attendance/monthly-reports', 'monthlyAttendanceReport');
    });

    Route::get('/handsfree-settings', [HandsfreeController::class, 'settings']);
});
