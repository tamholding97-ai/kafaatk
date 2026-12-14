<?php

use App\Http\Controllers\Settings\AddonSettingController;
use App\Http\Controllers\Settings\BrandSettingController;
use App\Http\Controllers\Settings\CommunicationSettingController;
use App\Http\Controllers\Settings\CurrencySettingController;
use App\Http\Controllers\Settings\Integration\GoogleOAuthController;
use App\Http\Controllers\Settings\Integration\IntegrationController;
use App\Http\Controllers\Settings\Integration\ZoomOAuthController;
use App\Http\Controllers\Settings\LanguageSettingController;
use App\Http\Controllers\Settings\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin/settings')->group(function () {

    /*
     * A workspace managing its own subscription.
     *
     * Reads and writes CENTRAL billing tables from inside a tenant request -
     * see TenantBillingController for why that is safe. Reachable only while
     * the workspace is in good standing; EnsureTenantIsActive blocks the whole
     * app before this, which is why there is no "pay to unlock" action here.
     */
    Route::controller(App\Http\Controllers\TenantBillingController::class)
        ->prefix('billing')->group(function () {
            Route::get('/', 'index')->name('billing.index')
                ->middleware('PermissionCheck:billing_read');
            Route::post('plan', 'changePlan')->name('billing.plan')
                ->middleware('PermissionCheck:billing_manage');
            Route::post('cancel', 'cancel')->name('billing.cancel')
                ->middleware('PermissionCheck:billing_manage');
            Route::post('resume', 'resume')->name('billing.resume')
                ->middleware('PermissionCheck:billing_manage');
        });

    /*
     * The joining code employees scan to point the mobile app at this workspace.
     *
     * Read-only, and gated on general_settings_read rather than a permission of
     * its own: the code carries only the subdomain label, which is already in
     * the address bar of every page. It sits behind Settings because that is
     * where it belongs in the UI, not because it is a secret.
     */
    Route::controller(App\Http\Controllers\CompanyQrController::class)
        ->prefix('company-qr')->middleware('PermissionCheck:general_settings_read')
        ->group(function () {
            Route::get('/', 'index')->name('company-qr.index');
            Route::get('print', 'print')->name('company-qr.print');
            Route::get('download', 'download')->name('company-qr.download');
        });

    // Currency
    Route::prefix('currencies')->controller(CurrencySettingController::class)->group(function () {
        Route::get('/', 'index')->name('settings.currencies.index')->middleware('PermissionCheck:currency_read');
        Route::post('/', 'store')->name('settings.currencies.store')->middleware('PermissionCheck:currency_create');
        Route::put('/{id}', 'update')->name('settings.currencies.update')->middleware('PermissionCheck:currency_update');
        Route::get('delete/{id}', 'destroy')->name('settings.currencies.destroy')->middleware('PermissionCheck:currency_delete');
    });
    // start settings
    Route::get('/', [SettingsController::class, 'index'])->name('manage.settings.view')->middleware('PermissionCheck:general_settings_read');
    Route::post('update', [SettingsController::class, 'update'])->name('manage.settings.update')->middleware(['PermissionCheck:general_settings_update', 'IsDemoMode']);
    // Integration Settings
    Route::get('/integrations', [IntegrationController::class, 'index'])->name('manage.integrations.view')->middleware('PermissionCheck:integration_settings_read');
    Route::post('/integrations/update', [IntegrationController::class, 'update'])->name('manage.integrations.update')->middleware(['PermissionCheck:integration_settings_update', 'IsDemoMode']);

    // Brand Settings
    Route::get('/branding', [BrandSettingController::class, 'index'])->name('manage.brandSetting.view')->middleware('PermissionCheck:branding_settings_read');
    Route::post('/branding/update', [BrandSettingController::class, 'update'])->name('manage.brandSetting.update')
        ->middleware(['PermissionCheck:branding_settings_update', 'IsDemoMode']);
    // Addon Settings
    Route::get('/addons', [AddonSettingController::class, 'index'])->name('manage.addonSettings.view')->middleware('PermissionCheck:addon_settings_read');
    Route::post('/addons/update', [AddonSettingController::class, 'update'])->name('manage.addonSettings.update')->middleware('PermissionCheck:addon_settings_update');

    // Communication Settings
    Route::get('/communications', [CommunicationSettingController::class, 'index'])->name('manage.communicationSettings.view')->middleware('PermissionCheck:communication_settings_read');
    Route::post('/communications/update', [CommunicationSettingController::class, 'update'])->name('manage.communicationSettings.update')->middleware('PermissionCheck:communication_settings_read');

    // Language Settings
    Route::controller(LanguageSettingController::class)->prefix('language-setup')->group(function () {
        Route::get('/', 'index')->name('language.index')->middleware('PermissionCheck:language_read');
        Route::post('/store', 'store')->name('language.store')->middleware(['PermissionCheck:language_create', 'IsDemoMode']);
        Route::put('/update/{id}', 'update')->name('language.update')->middleware(['PermissionCheck:language_update', 'IsDemoMode']);

        Route::get('/setup/{language}', 'setup')->name('language.setup')->middleware('PermissionCheck:language_update');
        // Route::post('/get-translate-file', 'getTranslateFile')->name('language.get_translate_file')->middleware('PermissionCheck:language_update');
        Route::post('/update-lang-term', 'updateLangTerm')->name('language.updateLangTerm')->middleware(['PermissionCheck:language_update', 'IsDemoMode']);
        Route::post('/update-single-term', 'updateSingleTerm')->name('language.updateSingleTerm')->middleware(['PermissionCheck:language_update', 'IsDemoMode']);
        Route::get('/make-default/{id}', 'makeDefault')->name('language.makeDefault')->middleware(['PermissionCheck:language_make_default', 'IsDemoMode']);
        Route::get('/make-active/{language}', 'makeActive')->name('language.makeActive')->middleware(['PermissionCheck:language_setup', 'IsDemoMode']);
        Route::get('/delete/{id}', 'destroy')->name('language.destroy')->middleware(['PermissionCheck:language_delete', 'IsDemoMode']);

        Route::post('/ajax-lang-change', 'ajaxLangChange')->name('language.ajaxLangChange');
    });
});

// Protected Google OAuth routes (require authentication)
Route::middleware('auth')->prefix('auth/google')->name('google.oauth.')->controller(GoogleOAuthController::class)->group(function () {
    Route::post('disconnect', 'disconnect')->name('disconnect');
    Route::get('status', 'status')->name('status');
    Route::get('debug-callback-url', 'debugCallbackUrl')->name('debug.callback.url');
    Route::post('generate-meeting-link', 'generateMeetingLink')->name('generate.meeting.link');
});

// Protected Zoom OAuth routes (require authentication)
Route::middleware('auth')->prefix('auth/zoom')->name('zoom.oauth.')->controller(ZoomOAuthController::class)->group(function () {
    Route::post('disconnect', 'disconnect')->name('disconnect');
    Route::get('status', 'status')->name('status');
    Route::get('debug', 'debugInfo')->name('debug');
    Route::post('generate-meeting-link', 'generateMeetingLink')->name('generate.meeting.link');
});
