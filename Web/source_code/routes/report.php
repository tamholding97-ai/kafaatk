<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'reports', 'middleware' => 'auth', 'controller' => ReportController::class], function () {
    Route::name('reports.')->group(function () {
        Route::get('/leave-report', 'leaveReport')->name('leave')->middleware('PermissionCheck:leave_report_read');
        Route::get('/tally-attendance-report', 'attendanceReport')->name('attendance')->middleware('PermissionCheck:tally_attendance_report_read');
        Route::get('/monthly-worksheet-report', 'attendanceReportDetail')->name('attendance.details')->middleware('PermissionCheck:monthly_worksheet_report_read');
        Route::get('/monthly-timesheet', 'monthlyTimeSheet')->name('monthly.timesheet')->middleware('PermissionCheck:monthly_timesheet_read');
        Route::get('/download', 'downloadPDF')->name('monthly.timesheet.download')->middleware('PermissionCheck:monthly_timesheet_read');
    });
});
