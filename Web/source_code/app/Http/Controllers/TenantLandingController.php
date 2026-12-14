<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The public front door of a single company's workspace.
 *
 * Replaces two things that were both wrong for a customer:
 *   - stancl's scaffold route, which printed "This is your multi-tenant
 *     application. The id of the current tenant is <id>" at the workspace root;
 *   - and before that, a bare redirect to /login, which gave an employee who
 *     typed their company address no idea whether they were in the right place.
 *
 * Everything shown here comes from the tenant's own database, so each workspace
 * presents its own company. Someone already signed in is sent straight to their
 * dashboard rather than being shown a marketing page they do not need.
 */
class TenantLandingController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->dashboardFor());
        }

        return view('tenant.landing', [
            'companyName' => $this->companyName(),
            'tagline' => globalSetting('company_description', 'brand') ?: null,
            'email' => globalSetting('company_email', 'brand') ?: null,
            'phone' => globalSetting('company_phone', 'brand') ?: null,
            'address' => globalSetting('company_address', 'brand') ?: null,
            'androidUrl' => globalSetting('android_url', 'brand') ?: null,
            'iosUrl' => globalSetting('ios_url', 'brand') ?: null,
            'logo' => globalSetting('logo', 'brand') ?: null,
        ]);
    }

    /**
     * The company's display name.
     *
     * brand_settings is authoritative because a tenant can edit it, but it is
     * blank on a workspace seeded before applyCompanyBranding() existed - so
     * fall back to the companies row the provisioner always fills, and only
     * then to the app name.
     */
    private function companyName(): string
    {
        $branded = globalSetting('company_name', 'brand');

        if (is_string($branded) && $branded !== '') {
            return $branded;
        }

        try {
            $company = DB::table('companies')->first();

            $name = $company->company_name ?? $company->name ?? null;

            if (is_string($name) && $name !== '') {
                return $name;
            }
        } catch (Throwable) {
            // A workspace whose schema is mid-provision must still render a
            // page rather than a 500.
        }

        return (string) config('app.name');
    }

    /**
     * Where a signed-in user belongs, by permission.
     *
     * Mirrors LoginController::userLogin() so the landing page and the login
     * form cannot disagree about where someone lands.
     */
    private function dashboardFor(): string
    {
        if (hasPermission('admin_dashboard')) {
            return 'admin.dashboard';
        }

        if (hasPermission('hr_dashboard')) {
            return 'hr.dashboard';
        }

        return 'staff.dashboard';
    }
}
