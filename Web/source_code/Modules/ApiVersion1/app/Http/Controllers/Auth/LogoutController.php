<?php

namespace Modules\ApiVersion1\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogoutController extends Controller
{
    public function logoutCurrent(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return successResponse('Logged out from this device successfully');
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return successResponse('Logged out from all devices successfully');
    }
}
