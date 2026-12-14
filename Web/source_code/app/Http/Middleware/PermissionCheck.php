<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PermissionCheck
{
    public function handle(Request $request, Closure $next, $permission)
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (in_array($user->status, ['suspended', 'terminated', 'retired', 'layoff', 'resigned'])) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if (in_array($permission, optional($user->permissions)->permissions)) {
                return $next($request);
            }
        }

        abort(403, 'Access Denied');
    }
}
