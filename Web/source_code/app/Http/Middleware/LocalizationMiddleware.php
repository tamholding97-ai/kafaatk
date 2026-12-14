<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LocalizationMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {

        if (Auth::check()) {
            App::setLocale(Auth::user()->lang ?? globalSetting('lang', 'base'));
        }

        /*
         * The break lock below is a WEB UI concern, and must never touch the API.
         *
         * It redirects an employee who is on a break to a dashboard, allowing
         * only a handful of routes through - and every name in that whitelist is
         * a WEB route. The mobile API's routes carry the name prefix `api.` and
         * no name of their own, so routeIs() is false for all of them and they
         * were ALL being redirected. That produced a deadlock nobody could
         * escape:
         *
         *   - POST /api/v1/attendance/break-end   -> 302 to the dashboard.
         *     The one call that ends a break was blocked BY the break lock, so
         *     the break could never be ended from the app.
         *   - every other API call                -> 302, which Dio follows to
         *     /staff/dashboard, which has no web session, which returns 401,
         *     which the app treats as an expired session and logs the user out.
         *
         * So an employee on a break was logged out seconds after every login,
         * on every device, and could not end the break to escape it. It looked
         * like an auth bug; it was this.
         *
         * An API client must get JSON, never a redirect to an HTML page. The
         * app enforces its own break lock (BreakLockOverlay) from the
         * `is_in_break` flag, which is the right layer for it.
         */
        if ($request->is('api/*') || $request->expectsJson()) {
            return $next($request);
        }

        $isRunningBreak = attendanceStatus('break');

        $allowedRoutes = [
            'admin.dashboard',
            'get.dashboard.data',
            'attendance.break.end',
            'attendance.checkout.modal',
            'staff.dashboard',
            'hr.dashboard',
            'today.activity',
        ];

        if ($isRunningBreak && ! request()->routeIs(...$allowedRoutes)) {
            return $this->redirectRoute();
        }

        return $next($request);
    }

    private function redirectRoute()
    {
        if (hasPermission('admin_dashboard')) {
            return redirect()->route('admin.dashboard');
        } elseif (hasPermission('hr_dashboard')) {
            return redirect()->route('hr.dashboard');
        } else {
            return redirect()->route('staff.dashboard');
        }
    }
}
