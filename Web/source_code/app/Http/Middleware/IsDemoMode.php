<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsDemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $errorMessage = 'This action is disabled in demo mode.';

        if (config('app.app_demo')) {
            if ($request->ajax()) {
                return errorResponse($errorMessage);
            } else {
                return redirect()->back()->with('error', $errorMessage);
            }
        }

        return $next($request);
    }
}
