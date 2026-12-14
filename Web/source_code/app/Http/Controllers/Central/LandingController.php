<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Plan;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Throwable;

/**
 * Public marketing page and signup flow. CENTRAL domain only.
 *
 * The form here posts to the same TenantSignupController endpoint the API uses,
 * so there is exactly one code path that can create a tenant and one place where
 * the subdomain rules are enforced. This controller renders; it never writes.
 */
class LandingController extends Controller
{
    /**
     * A short list rather than DateTimeZone::listIdentifiers() in full.
     *
     * The full list is ~420 entries, which is a poor first impression in a
     * signup form and invites mis-selection. These cover the regions the product
     * is sold into; the tenant can change it in settings afterwards, and the
     * value is validated against the real timezone list either way.
     */
    private const COMMON_TIMEZONES = [
        'Asia/Riyadh', 'Asia/Dubai', 'Asia/Kuwait', 'Asia/Qatar', 'Asia/Bahrain',
        'Asia/Muscat', 'Asia/Amman', 'Asia/Beirut', 'Asia/Baghdad', 'Africa/Cairo',
        'Asia/Karachi', 'Asia/Kolkata', 'Asia/Dhaka', 'Asia/Jakarta', 'Asia/Singapore',
        'Europe/London', 'Europe/Paris', 'Europe/Berlin', 'Europe/Istanbul',
        'America/New_York', 'America/Chicago', 'America/Los_Angeles', 'UTC',
    ];

    private const CURRENCIES = [
        'SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'EGP', 'JOD',
        'USD', 'EUR', 'GBP', 'INR', 'PKR', 'BDT',
    ];

    public function __invoke(): View
    {
        /*
         * A missing or unmigrated plans table must not take down the public
         * landing page - the page's job is to let someone sign up, and signup
         * does not depend on a plan being displayed. Pricing simply disappears.
         */
        try {
            $plans = Plan::query()
                ->where('is_active', true)
                ->where('is_public', true)
                ->orderBy('sort_order')
                ->orderBy('price')
                ->get();
        } catch (Throwable) {
            $plans = collect();
        }

        $valid = DateTimeZone::listIdentifiers();

        return view('central.landing', [
            'plans' => $plans,
            'rootDomain' => config('tenancy_domains.root'),
            'timezones' => array_values(array_intersect(self::COMMON_TIMEZONES, $valid)),
            'currencies' => self::CURRENCIES,
            'defaultTimezone' => 'Asia/Riyadh',
            'defaultCurrency' => 'SAR',
        ]);
    }
}
