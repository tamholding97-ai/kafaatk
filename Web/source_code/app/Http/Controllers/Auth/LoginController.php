<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function loginForm()
    {
        $data['users'] = User::select('name', 'email', 'password')->limit(4)->get();

        return view('auth.login')->with($data);
    }

    public function login(LoginRequest $request)
    {
        try {
            $credentials = $request->only('email', 'password');
            $user = User::with(['role', 'permissions', 'dutySchedules', 'attendanceConfig'])->where('email', $request->email)->first();

            if (! $user) {
                return redirect()->back()->withInput($request->only('email'))->withErrors(['email' => 'The email does not exist in our records']);
            }

            if ($user->dutySchedules->count() < 1 || empty($user->attendanceConfig->weekends) || empty($user->attendanceConfig->time_zone)) {
                return redirect()->back()->withInput($request->only('email'))->withErrors(['login_form_error' => 'Your account is not fully configured yet. Please contact with your administrator.']);
            }

            if (in_array($user->status, ['suspended', 'terminated', 'retired', 'layoff', 'resigned'])) {
                return redirect()->back()->withInput($request->only('email'))->withErrors(['login_form_error' => 'Your account is not active. Please contact with your administrator.']);
            }

            session()->put('session_branch_id', $user->branch_id);
            session()->put('session_company_id', $user->company_id);

            if (isModuleActive('SingleDeviceLogin')) {
                if (hasPermission('ignore_single_device_login', $user)) {
                    return $this->userLogin($credentials, $user, $request->device_uuid, $request);
                }

                if ($user->isLoggedInFromDevice($request->device_uuid)) {
                    return $this->userLogin($credentials, $user, $request->device_uuid, $request);
                } else {
                    return redirect()->back()->withInput($request->only('email'))->withErrors(['email' => 'User already registered with another device']);
                }
            } else {
                return $this->userLogin($credentials, $user, $request->device_uuid, $request);
            }
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function userLogin($input, $user, $uuid, $request)
    {
        if (isModuleActive('SingleDeviceLogin')) {
            if ($user->role->web_login != 1 && ! $user->hasPermission('ignore_single_device_login')) {
                throwException('You don\'t have permission to login');
            }
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($input, $remember)) {
            if (isModuleActive('SingleDeviceLogin')) {
                $user->updateDeviceLog([
                    'device_uuid' => $uuid,
                    'device_info' => request()->server('HTTP_USER_AGENT'),
                    'last_login_device' => 'web',
                ]);
            }

            // Determine default dashboard based on permissions
            $defaultDashboard = 'staff.dashboard';
            if (hasPermission('admin_dashboard')) {
                $defaultDashboard = 'admin.dashboard';
            } elseif (hasPermission('hr_dashboard')) {
                $defaultDashboard = 'hr.dashboard';
            } elseif (hasPermission('staff_dashboard')) {
                $defaultDashboard = 'staff.dashboard';
            }

            // Redirect to intended URL or default dashboard
            return redirect()->intended(route($defaultDashboard))->with('success', 'Login successful');
        } else {
            return redirect()->back()->withErrors(['login_form_error' => 'Credentials do not match our records']);
        }
    }
}
