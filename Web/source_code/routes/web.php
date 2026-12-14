<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\EmployeeDirectoryController;
use App\Http\Controllers\ExpenseClaimController;
use App\Http\Controllers\Leave\LeaveRequestController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PWAController;
use App\Http\Controllers\ResignationController;
use App\Http\Controllers\Settings\AddonController;
use App\Http\Controllers\Settings\Integration\GoogleOAuthController;
use App\Http\Controllers\Settings\Integration\ZoomOAuthController;
use App\Http\Controllers\StickyNoteController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TerminationController;
use App\Http\Controllers\UserController;
use App\Models\Attendance\Attendance;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
 * The workspace's public front door.
 *
 * Was a bare redirect to /login - and in practice was not even reached, because
 * stancl's routes/tenant.php scaffold registered its own `/` from inside
 * app->booted() and won the lookup, printing a developer placeholder to every
 * customer. That scaffold route is now removed; see routes/tenant.php.
 */
Route::get('/', App\Http\Controllers\TenantLandingController::class)->name('tenant.home');

Route::middleware('guest')->controller(LoginController::class)->group(function () {
    Route::get('/login', 'loginForm')->name('login.form');
    Route::post('/login', 'login')->name('login');
});

// Public OAuth routes (must be accessible without auth middleware for OAuth callbacks)
Route::prefix('auth/google')->name('google.oauth.')->controller(GoogleOAuthController::class)->group(function () {
    Route::get('authorize', 'redirectToGoogle')->name('auth');
    Route::get('callback', 'callback')->name('callback');
});

Route::prefix('auth/zoom')->name('zoom.oauth.')->controller(ZoomOAuthController::class)->group(function () {
    Route::get('authorize', 'initiateAuth')->name('auth');
    Route::get('callback', 'handleCallback')->name('callback');
});

Route::middleware('auth')->group(function () {
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/admin/dashboard', 'adminDashboard')->name('admin.dashboard')->middleware('PermissionCheck:admin_dashboard');
        Route::get('/hr/dashboard', 'hrDashboard')->name('hr.dashboard')->middleware('PermissionCheck:hr_dashboard');
        Route::get('/staff/dashboard', 'staffDashboard')->name('staff.dashboard')->middleware('PermissionCheck:staff_dashboard');
        Route::get('/today-activities', 'todayActivity')->name('today.activity');
        Route::get('/logout', 'logout')->name('dashboard.logout');
    });

    Route::controller(NoticeController::class)->prefix('notices')->group(function () {
        Route::get('/', 'index')->name('notice.index')->middleware('PermissionCheck:notice_read');
        Route::get('show/{id}', 'show')->name('notice.show')->middleware('PermissionCheck:notice_read');
        Route::post('store', 'store')->name('notice.store')->middleware('PermissionCheck:notice_create');
        Route::put('update/{id}', 'update')->name('notice.update')->middleware('PermissionCheck:notice_update');
        Route::get('delete/{id}', 'delete')->name('notice.delete')->middleware('PermissionCheck:notice_delete');
        Route::get('download/{id}', 'downloadPDF')->name('notice.download');
    });

    Route::prefix('leave')->group(function () {
        // Leave Request
        Route::controller(LeaveRequestController::class)->prefix('request')->group(function () {
            Route::get('/', 'index')->name('leave.request.index')->middleware('PermissionCheck:leave_request_read');
            Route::get('/create', 'create')->name('leave.request.create')->middleware('PermissionCheck:leave_request_create');
            Route::post('/store', 'store')->name('leave.request.store')->middleware('PermissionCheck:leave_request_create');
            Route::get('/view/{leaveRequest}', 'view')->name('leave.request.view')->middleware('PermissionCheck:leave_request_read');
            Route::get('/leave-log', 'leaveLog')->name('leave.request.leaveLog')->middleware('PermissionCheck:leave_request_read');
            Route::get('/action/{leaveRequest}', 'action')->name('leave.request.action')->middleware('PermissionCheck:leave_request_update');
            Route::put('/update/{leaveRequest}', 'update')->name('leave.request.update')->middleware('PermissionCheck:leave_request_update');
            Route::get('/delete/{leaveRequest}', 'destroy')->name('leave.request.destroy')->middleware('PermissionCheck:leave_request_delete');
        });
    });

    Route::controller(StickyNoteController::class)->prefix('sticky-notes')->group(function () {
        Route::get('/', 'index')->name('sticky-note.index')->middleware('PermissionCheck:note_read');
        Route::post('/store', 'store')->name('sticky-note.store')->middleware('PermissionCheck:note_create');
        Route::put('/update/{id}', 'update')->name('sticky-note.update')->middleware('PermissionCheck:note_update');
        Route::get('/delete/{id}', 'destroy')->name('sticky-note.destroy')->middleware('PermissionCheck:note_delete');
    });

    // Appointment
    Route::controller(AppointmentController::class)->prefix('appointment')->name('appointment.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('PermissionCheck:appointment_read');
        Route::get('create', 'create')->name('create')->middleware('PermissionCheck:appointment_create');
        Route::post('/', 'store')->name('store')->middleware('PermissionCheck:appointment_create');
        Route::get('/{appointment}', 'show')->name('show')->middleware('PermissionCheck:appointment_read');
        Route::get('edit/{appointment}', 'edit')->name('edit')->middleware('PermissionCheck:appointment_update');
        Route::put('update/{appointment}', 'update')->name('update')->middleware('PermissionCheck:appointment_update');
        Route::get('delete/{appointment}', 'delete')->name('delete')->middleware('PermissionCheck:appointment_delete');
        Route::post('/employees-by-ids', 'getEmployeesByIds')->name('employees-by-ids')->middleware('PermissionCheck:appointment_read');
        Route::post('/{appointment}/status', 'updateStatus')->name('status')->middleware('PermissionCheck:appointment_update');

        Route::post('/{appointment}/notes', 'storeNote')->name('notes.store')->middleware('PermissionCheck:appointment_update');
        Route::get('/{appointment}/notes/{note}/delete', 'destroyNote')->name('notes.destroy')->middleware('PermissionCheck:appointment_update');
    });

    // Support Tickets
    Route::controller(SupportController::class)->prefix('support-tickets')->group(function () {
        Route::get('/', 'index')->name('supportTicket.index')->middleware('PermissionCheck:support_ticket_manage');
        Route::get('/self', 'self')->name('supportTicket.self')->middleware('PermissionCheck:support_ticket_create');
        Route::get('conversation/{id}', 'ticketConversation')->name('supportTicket.ticketConversation')->middleware('PermissionCheck:support_ticket_create');
        Route::post('store', 'store')->name('supportTicket.store')->middleware('PermissionCheck:support_ticket_create');
        Route::post('update/{id}', 'update')->name('supportTicket.update')->middleware('PermissionCheck:support_ticket_manage');
        Route::post('reply/{ticket}', 'ticketReplyStore')->name('supportTicket.reply')->middleware('PermissionCheck:support_ticket_create');
        Route::get('ticket/delete/{id}', 'delete')->name('supportTicket.delete')->middleware('PermissionCheck:support_ticket_delete');
    });

    // Addon Installer Routes
    Route::controller(AddonController::class)->prefix('addons')->middleware('PermissionCheck:addons_read')->group(function () {
        Route::get('/', 'index')->name('addons.index');
        Route::get('/module-icon/{module}', 'getModuleIcon')->name('addons.moduleIcon');
        Route::post('/upload', 'upload')->name('addons.upload')->middleware('IsDemoMode');
        Route::get('/preview/{token}', 'preview')->name('addons.preview');
        Route::get('/steps/{token}', 'getInstallSteps')->name('addons.getSteps');
        Route::post('/upload-plugin/{token}', 'uploadPlugin')->name('addons.uploadPlugin')->middleware('IsDemoMode');
        Route::post('/execute-step/{token}', 'executeStep')->name('addons.executeStep')->middleware('IsDemoMode');
        Route::post('/complete-install/{token}', 'completeInstall')->name('addons.completeInstall')->middleware('IsDemoMode');
        Route::post('/install/{token}', 'install')->name('addons.install')->middleware('IsDemoMode');
        Route::post('/start-install/{addon}', 'startInstallation')->name('addons.startInstall')->middleware('IsDemoMode');
        Route::post('/cancel/{token}', 'cancelInstall')->name('addons.cancel');
        Route::post('/update-status', 'changeStatus')->name('addons.changeStatus')->middleware('IsDemoMode');
        Route::delete('/delete/{addon}', 'delete')->name('addons.delete')->middleware('IsDemoMode');
    });

    Route::controller(EmployeeDirectoryController::class)->prefix('employee-directories')->group(function () {
        Route::get('/', 'index')->name('employee-directory.index');
    });

    // Expense Claim
    Route::controller(ExpenseClaimController::class)->prefix('expense-claim')->group(function () {
        Route::get('/', 'index')->name('expense-claim.index')->middleware('PermissionCheck:expense_claim_read');
        Route::post('/store', 'store')->name('expense-claim.store')->middleware('PermissionCheck:expense_claim_create');
        Route::put('/update/{id}', 'update')->name('expense-claim.update')->middleware('PermissionCheck:expense_claim_update');
        Route::get('/delete/{id}', 'delete')->name('expense-claim.delete')->middleware('PermissionCheck:expense_claim_delete');
        Route::get('/all-claims', 'allClaims')->name('expense-claim.allClaims')->middleware('PermissionCheck:expense_claim_requests');
        Route::get('edit/{id}', 'edit')->name('expense-claim.edit')->middleware('PermissionCheck:expense_claim_requests');
        Route::put('/update-status/{id}', 'updateAdmin')->name('expense-claim.updateAdmin')->middleware('PermissionCheck:expense_claim_requests');
    });

    // Promotion
    Route::controller(PromotionController::class)->prefix('promotions')->group(function () {
        Route::get('/', 'index')->name('promotion.index')->middleware('PermissionCheck:promotion_read');
        Route::get('/employee-designation', 'employeeDesignation')->name('promotion.getEmployeeDesignation');
        Route::post('/store', 'store')->name('promotion.store')->middleware('PermissionCheck:promotion_create');
        Route::put('/update/{promotion}', 'update')->name('promotion.update')->middleware('PermissionCheck:promotion_update');
        Route::get('/delete/{promotion}', 'destroy')->name('promotion.destroy')->middleware('PermissionCheck:promotion_delete');
    });

    // Resignation
    Route::controller(ResignationController::class)->prefix('resignations')->group(function () {
        Route::get('/', 'index')->name('resignation.index')->middleware('PermissionCheck:resignation_read');
        Route::post('/store', 'store')->name('resignation.store')->middleware('PermissionCheck:resignation_create');
        Route::put('/update/{resignation}', 'update')->name('resignation.update')->middleware('PermissionCheck:resignation_update');
        Route::get('/delete/{resignation}', 'destroy')->name('resignation.destroy')->middleware('PermissionCheck:resignation_delete');
    });

    // Termination
    Route::controller(TerminationController::class)->prefix('terminations')->group(function () {
        Route::get('/', 'index')->name('termination.index')->middleware('PermissionCheck:termination_read');
        Route::post('/store', 'store')->name('termination.store')->middleware('PermissionCheck:termination_create');
        Route::put('/update/{termination}', 'update')->name('termination.update')->middleware('PermissionCheck:termination_update');
        Route::get('/delete/{termination}', 'destroy')->name('termination.destroy')->middleware('PermissionCheck:termination_delete');
    });

    // Salary Review
    Route::controller(UserController::class)->prefix('salary-review')->group(function () {
        Route::get('/', 'salaryReviewIndex')->name('salary-review.index')->middleware('PermissionCheck:termination_read');
        Route::post('/process', 'processSalaryReview')->name('salary-review.process')->middleware('PermissionCheck:termination_update');
    });

    // Attendance
    Route::controller(AttendanceController::class)->prefix('attendance')->group(function () {
        Route::get('/', 'index')->name('attendance.index')->middleware('PermissionCheck:attendance_read');
        Route::get('/absent', 'absentList')->name('attendance.absentUser')->middleware('PermissionCheck:attendance_read');

        // Checkin / Checkout
        Route::get('/checkin-modal', 'checkinModal')->name('attendance.checkin.modal')->middleware('PermissionCheck:attendance_create');
        Route::post('/checkin', 'checkin')->name('attendance.checkin')->middleware('PermissionCheck:attendance_create');
        Route::get('/checkout-modal', 'checkoutModal')->name('attendance.checkout.modal')->middleware('PermissionCheck:attendance_create');
        Route::post('/checkout', 'checkout')->name('attendance.checkout')->middleware('PermissionCheck:attendance_create');

        // Break
        Route::post('/break/start', 'breakStart')->name('attendance.break.start')->middleware('PermissionCheck:attendance_create');
        Route::post('/break/end', 'breakEnd')->name('attendance.break.end')->middleware('PermissionCheck:attendance_create');

        // Manual Attendance
        Route::prefix('manual')->group(function () {
            Route::get('/', 'manualCreate')->name('attendance.manual.create')->middleware('PermissionCheck:manual_attendance_create');
            Route::post('/checkin', 'manualCheckIn')->name('attendance.manual.checkin')->middleware(['PermissionCheck:manual_attendance_create', 'IsDemoMode']);
            Route::post('/checkout', 'manualCheckOut')->name('attendance.manual.checkout')->middleware(['PermissionCheck:manual_attendance_create', 'IsDemoMode']);
            Route::post('/break', 'manualBreak')->name('attendance.manual.break')->middleware(['PermissionCheck:manual_attendance_create', 'IsDemoMode']);
        });
    });

    Route::post('bulk-action', [BulkActionController::class, 'handle'])->name('bulk.action');

    // Database Backup
    Route::controller(DatabaseBackupController::class)->prefix('database-backup')->group(function () {
        Route::get('/', 'index')->name('database.backup.index')->middleware('PermissionCheck:database_backup_read');
        Route::post('/store', 'store')->name('database.backup.store')->middleware('PermissionCheck:database_backup_create');
        Route::get('/download/{backup}', 'download')->name('database.backup.download')->middleware('PermissionCheck:database_backup_download');
        Route::get('/delete/{backup}', 'destroy')->name('database.backup.delete')->middleware('PermissionCheck:database_backup_delete');
    });
});

Route::prefix('pages')
    ->controller(PageController::class)
    ->group(function () {
        Route::get('privacy-policy', 'privacyPolicy')->name('page.privacyPolicy');
        Route::get('terms-and-conditions', 'termsAndConditions')->name('page.termsAndConditions');
        Route::get('support-24-7', 'support24')->name('page.support24');
    });

Route::get('/manifest.json', [PWAController::class, 'manifest'])->name('pwa.manifest');

Route::get('/components', function () {
    return view('component');
})->name('components');

Route::get('/sw.js', function () {
    return response()->file(public_path('sw.js'), [
        'Content-Type' => 'application/javascript',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.service-worker');

Route::get('storage-link', function () {
    Artisan::call('storage:link');

    return 'success';
});

Route::get('optimize-clear', function () {
    Artisan::call('optimize:clear');
    Artisan::call('optimize');

    return 'success';
});

Route::get('cache-clear', function () {
    Artisan::call('optimize:clear');
    Artisan::call('optimize');

    return redirect()->back()->with('success', _trans('common.Cache Clear Successfully'));
})->name('cache.clear');

Route::get('attendance-clear', function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=0;');

    Attendance::truncate();

    DB::statement('SET FOREIGN_KEY_CHECKS=1;');

    return 'Attendance clear successfully';
});

/*
| Tenant file serving.
|
| Uploads live on the current tenant's disk (storage/tenant<id>/...), which the
| shared `public/storage` symlink does not reach - so /storage/... URLs cannot
| resolve a tenant's file. Everything is served through this authenticated
| route instead, which also fixes the fact that attendance selfies, ID
| documents and payslips were previously readable by anyone who could guess a
| time()+uniqid() filename. See docs/tenancy-audit.md §12.
*/
/*
| `auth:web,sanctum` rather than `auth`: one URL, two first-party clients.
|
| The admin panel arrives with a session cookie; the browser app on
| app.kafaatk.com arrives with a Sanctum bearer token and no cookie at all
| (SESSION_DOMAIN is pinned to null so a session cannot span tenant
| subdomains). Under the bare `auth` guard every uploaded image in that client
| was a 302 to `/`.
|
| This does not widen access. A Sanctum token lives in the tenant's own
| personal_access_tokens table, so it only authenticates on the host that
| issued it, and the controller still reads from the initialised tenant's disk.
*/
Route::middleware('auth:web,sanctum')
    ->get('files/{path}', [\App\Http\Controllers\TenantFileController::class, 'show'])
    ->where('path', '.*')
    ->name('tenant.file');

/*
| Impersonation redemption. TENANT side.
|
| The operator panel (central) mints a single-use, short-lived token; this route
| redeems it inside the tenant's own origin, which is the only place the
| resulting session is valid. UserImpersonation::makeResponse() verifies the
| token belongs to THIS tenant, enforces the TTL, logs the user in and deletes
| the token.
|
| Deliberately unauthenticated - establishing the session is the whole purpose -
| but it is useless without a valid unexpired token, and every issuance is
| recorded in the central audit log by App\Services\Tenancy\TenantImpersonator.
*/
Route::get('impersonate/{token}', function (string $token) {
    return \Stancl\Tenancy\Features\UserImpersonation::makeResponse($token);
})->name('tenant.impersonate');
