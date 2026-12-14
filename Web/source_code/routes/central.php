<?php

/*
|--------------------------------------------------------------------------
| Central Routes
|--------------------------------------------------------------------------
|
| Served ONLY from the central hosts (kafaatk.com, www.kafaatk.com) - see
| config/tenancy.php 'central_domains'. These routes run on the central
| database connection and must never resolve a tenant.
|
| Nothing here may read tenant business data. Anything that needs to act on a
| tenant's records does so through an explicit, audited tenancy()->initialize()
| block, not by querying whatever connection happens to be active.
|
| Deliberately minimal for now. The real surfaces land in their own phases:
|   - Public signup + subdomain reservation ... Phase 3
|   - Subscriptions, invoices, webhooks ....... Phase 4
|   - Super-admin panel at /admin/dashboard ... Phase 6
|
*/

use App\Http\Controllers\Central\TenantSignupController;
use Illuminate\Support\Facades\Route;

/*
 * Public tenant signup (Phase 3).
 *
 * Rate-limited because a successful call creates a DATABASE - an unthrottled
 * signup form is a trivial way to exhaust the MySQL server.
 *
 * CSRF is excluded deliberately. These are stateless JSON endpoints for an
 * unauthenticated visitor: there is no session and no ambient authority for a
 * forged request to borrow, so a CSRF token protects nothing here. The
 * meaningful controls are the throttle above and the validation in
 * TenantSignupRequest.
 */
Route::middleware('throttle:10,1')
    ->withoutMiddleware([Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->group(function () {
        Route::post('/signup', [TenantSignupController::class, 'store'])->name('central.signup');

        Route::get('/signup/check/{subdomain}', [TenantSignupController::class, 'checkSubdomain'])
            ->name('central.signup.check');
    });

/*
 * Operator panel: kafaatk.com/admin/...
 *
 * EnsureSuperAdmin rejects anything not on a central host, anything running
 * inside a tenant context, and anyone not authenticated on the `super_admin`
 * guard. Sessions are needed for that guard, hence the `web` group inherited
 * from the parent registration in bootstrap/app.php.
 */
/*
 * Operator sign-in.
 *
 * Deliberately OUTSIDE the EnsureSuperAdmin group - that middleware requires an
 * authenticated operator, so putting the login form behind it makes signing in
 * impossible. It carries its own host check instead, so the form is not served
 * from a tenant subdomain.
 *
 * Authenticates on the `super_admin` guard only. A tenant employee credential
 * can never satisfy it, because that guard's provider reads the central
 * super_admins table and nothing else.
 */
Route::prefix('admin')->name('central.admin.')->group(function () {
    $auth = App\Http\Controllers\Central\Admin\OperatorAuthController::class;

    Route::get('/login', [$auth, 'show'])->name('login');
    Route::post('/login', [$auth, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::post('/logout', [$auth, 'logout'])->name('logout');
});

Route::prefix('admin')->name('central.admin.')
    ->middleware(App\Http\Middleware\EnsureSuperAdmin::class)
    ->group(function () {
        $c = App\Http\Controllers\Central\Admin\TenantAdminController::class;

        Route::get('/dashboard', [$c, 'dashboard'])->name('dashboard');
        Route::get('/tenants', [$c, 'index'])->name('tenants.index');
        Route::get('/tenants/{tenant}', [$c, 'show'])->name('tenants.show');
        Route::get('/failed-jobs', [$c, 'failedJobs'])->name('failed-jobs');

        // State-changing operations. Each writes an audit entry naming the
        // operator who performed it.
        Route::post('/tenants/{tenant}/plan', [$c, 'changePlan'])->name('tenants.plan');
        Route::post('/tenants/{tenant}/extend', [$c, 'extend'])->name('tenants.extend');
        Route::post('/tenants/{tenant}/suspend', [$c, 'suspend'])->name('tenants.suspend');
        Route::post('/tenants/{tenant}/reactivate', [$c, 'reactivate'])->name('tenants.reactivate');
        Route::post('/tenants/{tenant}/impersonate', [$c, 'impersonate'])->name('tenants.impersonate');

        /*
         * HTML panel. Same capability as the JSON endpoints above, behind the
         * same EnsureSuperAdmin gate; the JSON API stays for scripting and for
         * the verification suite.
         */
        $ui = App\Http\Controllers\Central\Admin\AdminUiController::class;

        Route::get('/', [$ui, 'dashboard'])->name('ui.dashboard');
        Route::get('/ui/tenants', [$ui, 'tenants'])->name('ui.tenants');
        Route::get('/ui/tenants/{tenant}', [$ui, 'tenant'])->name('ui.tenant');
        Route::get('/ui/failed-jobs', [$ui, 'failedJobs'])->name('ui.jobs');

        /*
         * Read-only browser over the central database.
         *
         * GET only, and the controller pins every query to the `central`
         * connection, so this cannot be turned into a view of tenant data.
         */
        $db = App\Http\Controllers\Central\Admin\CentralDatabaseController::class;

        Route::get('/ui/database', [$db, 'index'])->name('ui.database');
        Route::get('/ui/database/{table}', [$db, 'table'])->name('ui.database.table');

        /*
        |------------------------------------------------------------------
        | Operator console CRUD
        |------------------------------------------------------------------
        |
        | All central-database only. The destructive verbs are deliberately
        | uneven, and that is the point:
        |
        |   plans, operators  -> real DELETE, guarded (a plan in use by a
        |                        subscription, or the last active owner, is
        |                        refused server-side)
        |   tenants           -> ARCHIVE only; never drops a customer database
        |   invoices/payments -> VOID only; financial records are evidence
        |   audit log         -> no write verbs at all; a trail an operator can
        |                        edit is not a trail
        */

        // --- workspaces -------------------------------------------------
        $tenantCrud = App\Http\Controllers\Central\Admin\TenantCrudController::class;

        Route::get('/ui/tenants/{tenant}/edit', [$tenantCrud, 'edit'])->name('tenants.edit');
        Route::put('/ui/tenants/{tenant}', [$tenantCrud, 'update'])->name('tenants.update');
        Route::post('/ui/tenants/{tenant}/archive', [$tenantCrud, 'archive'])->name('tenants.archive');
        Route::post('/ui/tenants/{tenant}/restore', [$tenantCrud, 'restore'])->name('tenants.restore');

        // --- plans ------------------------------------------------------
        $plans = App\Http\Controllers\Central\Admin\PlanController::class;

        Route::get('/ui/plans', [$plans, 'index'])->name('plans.index');
        Route::get('/ui/plans/create', [$plans, 'create'])->name('plans.create');
        Route::post('/ui/plans', [$plans, 'store'])->name('plans.store');
        Route::get('/ui/plans/{plan}/edit', [$plans, 'edit'])->name('plans.edit');
        Route::put('/ui/plans/{plan}', [$plans, 'update'])->name('plans.update');
        Route::post('/ui/plans/{plan}/toggle', [$plans, 'toggle'])->name('plans.toggle');
        Route::delete('/ui/plans/{plan}', [$plans, 'destroy'])->name('plans.destroy');

        // --- subscriptions ----------------------------------------------
        $subs = App\Http\Controllers\Central\Admin\SubscriptionController::class;

        Route::get('/ui/subscriptions', [$subs, 'index'])->name('subscriptions.index');
        Route::get('/ui/subscriptions/{subscription}', [$subs, 'show'])->name('subscriptions.show');
        Route::post('/ui/subscriptions/{subscription}/plan', [$subs, 'changePlan'])->name('subscriptions.plan');
        Route::post('/ui/subscriptions/{subscription}/extend', [$subs, 'extend'])->name('subscriptions.extend');
        Route::post('/ui/subscriptions/{subscription}/suspend', [$subs, 'suspend'])->name('subscriptions.suspend');
        Route::post('/ui/subscriptions/{subscription}/reactivate', [$subs, 'reactivate'])->name('subscriptions.reactivate');
        Route::post('/ui/subscriptions/{subscription}/invoice', [$subs, 'issueInvoice'])->name('subscriptions.invoice');

        // --- invoices ---------------------------------------------------
        $invoices = App\Http\Controllers\Central\Admin\InvoiceController::class;

        Route::get('/ui/invoices', [$invoices, 'index'])->name('invoices.index');
        Route::get('/ui/invoices/{invoice}', [$invoices, 'show'])->whereNumber('invoice')->name('invoices.show');
        Route::post('/ui/invoices/{invoice}/void', [$invoices, 'void'])->whereNumber('invoice')->name('invoices.void');
        Route::post('/ui/invoices/{invoice}/mark-paid', [$invoices, 'markPaid'])->whereNumber('invoice')->name('invoices.mark-paid');

        // --- payment provider credentials -------------------------------
        $paySettings = App\Http\Controllers\Central\Admin\PaymentSettingsController::class;

        Route::get('/ui/payment-settings', [$paySettings, 'edit'])->name('payment-settings.edit');
        Route::put('/ui/payment-settings', [$paySettings, 'update'])->name('payment-settings.update');
        Route::post('/ui/payment-settings/test', [$paySettings, 'test'])->name('payment-settings.test');
        Route::post('/ui/payment-settings/enforcement', [$paySettings, 'enforcement'])->name('payment-settings.enforcement');
        Route::post('/ui/payment-settings/selfie', [$paySettings, 'selfieEnforcement'])->name('payment-settings.selfie');

        /*
         * Kafaat's own outbound mail account. Serves platform mail (signup,
         * invoices, dunning) AND acts as the fallback for any workspace that has
         * not configured SMTP of its own.
         */
        $mailSettings = App\Http\Controllers\Central\Admin\MailSettingsController::class;

        Route::get('/ui/mail-settings', [$mailSettings, 'edit'])->name('mail-settings.edit');
        Route::put('/ui/mail-settings', [$mailSettings, 'update'])->name('mail-settings.update');
        Route::post('/ui/mail-settings/test', [$mailSettings, 'test'])->name('mail-settings.test');

        // Firebase service account for mobile push.
        $pushSettings = App\Http\Controllers\Central\Admin\PushSettingsController::class;

        Route::get('/ui/push-settings', [$pushSettings, 'edit'])->name('push-settings.edit');
        Route::put('/ui/push-settings', [$pushSettings, 'update'])->name('push-settings.update');
        Route::post('/ui/push-settings/test', [$pushSettings, 'test'])->name('push-settings.test');

        // --- payments (read-only ledger) --------------------------------
        Route::get('/ui/payments', [App\Http\Controllers\Central\Admin\PaymentController::class, 'index'])
            ->name('payments.index');

        // --- webhook deliveries -----------------------------------------
        $hooks = App\Http\Controllers\Central\Admin\WebhookEventController::class;

        Route::get('/ui/webhooks', [$hooks, 'index'])->name('webhooks.index');
        Route::get('/ui/webhooks/{event}', [$hooks, 'show'])->whereNumber('event')->name('webhooks.show');
        Route::post('/ui/webhooks/{event}/replay', [$hooks, 'replay'])->whereNumber('event')->name('webhooks.replay');

        // --- operators --------------------------------------------------
        $operators = App\Http\Controllers\Central\Admin\OperatorController::class;

        Route::get('/ui/operators', [$operators, 'index'])->name('operators.index');
        Route::get('/ui/operators/create', [$operators, 'create'])->name('operators.create');
        Route::post('/ui/operators', [$operators, 'store'])->name('operators.store');
        Route::get('/ui/operators/{operator}/edit', [$operators, 'edit'])->name('operators.edit');
        Route::put('/ui/operators/{operator}', [$operators, 'update'])->name('operators.update');
        Route::post('/ui/operators/{operator}/toggle', [$operators, 'toggle'])->name('operators.toggle');
        Route::delete('/ui/operators/{operator}', [$operators, 'destroy'])->name('operators.destroy');

        // --- audit log (read only, no write verbs by design) -------------
        $audit = App\Http\Controllers\Central\Admin\AuditLogController::class;

        Route::get('/ui/audit', [$audit, 'index'])->name('audit.index');
        Route::get('/ui/audit/{id}', [$audit, 'show'])->whereNumber('id')->name('audit.show');

        Route::post('/ui/tenants/{tenant}/plan', [$ui, 'changePlan'])->name('ui.tenant.plan');
        Route::post('/ui/tenants/{tenant}/extend', [$ui, 'extend'])->name('ui.tenant.extend');
        Route::post('/ui/tenants/{tenant}/suspend', [$ui, 'suspend'])->name('ui.tenant.suspend');
        Route::post('/ui/tenants/{tenant}/reactivate', [$ui, 'reactivate'])->name('ui.tenant.reactivate');
        Route::post('/ui/tenants/{tenant}/impersonate', [$ui, 'impersonate'])->name('ui.tenant.impersonate');
    });

/*
 * Inbound gateway webhooks.
 *
 * No CSRF and no session: a provider posts server-to-server. Authenticity comes
 * from the signature check inside the controller, which rejects anything
 * unverified before it can touch a subscription.
 */
Route::post('/webhooks/{gateway}', [App\Http\Controllers\Central\WebhookController::class, 'handle'])
    ->withoutMiddleware([Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('central.webhook');

/*
 * The page a workspace pays on. Deliberately NOT behind tenant middleware: a
 * suspended workspace is locked out of its own app but must still be able to
 * pay its way back in from a link an operator sends.
 */
Route::prefix('checkout')->group(function () {
    $checkout = App\Http\Controllers\Central\CheckoutController::class;

    Route::get('/{tenant}', [$checkout, 'show'])->name('central.checkout');

    // Creates a Stripe Checkout Session and redirects away.
    Route::post('/{tenant}/stripe', [$checkout, 'stripe'])->name('central.checkout.stripe');

});

/*
 * Public landing page + registration flow.
 *
 * The signup form on this page posts to the /signup endpoint above, so tenant
 * creation has a single code path regardless of whether it was driven by the
 * marketing page or by an API client.
 */
Route::get('/', App\Http\Controllers\Central\LandingController::class)->name('central.home');

/*
 * Where a company QR code points.
 *
 * The code an employee scans is `https://<root>/w/<label>`, wrapped in a URL so
 * that scanning it with the phone's own camera app - which many people will do
 * before they realise they should scan from inside our app - lands somewhere
 * that explains itself rather than showing raw text.
 *
 * The page cannot bind the app to a workspace; only the in-app scanner can do
 * that. All it does is confirm the workspace name and say where to scan.
 *
 * Deliberately says the SAME thing for an unknown label as for a known one, so
 * this cannot be walked to enumerate which companies exist here.
 */
Route::get('/w/{label}', App\Http\Controllers\Central\WorkspaceCodeController::class)
    ->where('label', '[A-Za-z0-9_]{1,40}')
    ->middleware('throttle:30,1')
    ->name('central.workspace-code');

/*
 * Machine-readable identity for the central app.
 *
 * Kept as a separate endpoint now that `/` returns HTML: deploy checks and the
 * routing verifier need to assert "this host is the CENTRAL app" without
 * pattern-matching a marketing page that is expected to change.
 */
Route::get('/central-info', function () {
    return response()->json([
        'service' => config('app.name'),
        'scope' => 'central',
        'root_domain' => config('tenancy_domains.root'),
        'message' => 'Central application. Tenant workspaces are served from <subdomain>.'
            .config('tenancy_domains.root'),
    ]);
})->name('central.info');

/*
 * Health check for the central app specifically.
 *
 * Separate from the framework's /up: this one asserts the CENTRAL connection is
 * reachable, which /up does not. A tenant subdomain being healthy tells you
 * nothing about the central database that owns billing and tenant records.
 */
Route::get('/central-health', function () {
    try {
        \Illuminate\Support\Facades\DB::connection('central')->getPdo();
        $tenants = \App\Models\Central\Tenant::count();
    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 503);
    }

    return response()->json(['status' => 'ok', 'tenants' => $tenants]);
})->name('central.health');
