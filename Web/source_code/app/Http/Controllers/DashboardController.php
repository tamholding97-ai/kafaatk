<?php

namespace App\Http\Controllers;

use App\Repositories\DashboardRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(protected DashboardRepository $repository) {}

    public function staffDashboard(Request $request)
    {
        $data = $this->repository->staffDashboard($request);

        return view('dashboards.staff-dashboard')->with($data);
    }

    public function hrDashboard(Request $request)
    {
        $data = $this->repository->hrDashboard($request);

        return view('dashboards.hr-dashboard')->with($data);
    }

    public function adminDashboard(Request $request)
    {
        $data = $this->repository->adminDashboard($request);

        return view('dashboards.admin-dashboard')->with($data);
    }

    public function todayActivity()
    {
        try {
            $todayActivities = $this->repository->todayActivity();

            return response()->json($todayActivities);
        } catch (Exception $exception) {
            info($exception->getMessage());

            return catchHandler($exception);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        return redirect()->route('login.form');
    }
}
