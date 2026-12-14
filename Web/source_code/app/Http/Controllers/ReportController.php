<?php

namespace App\Http\Controllers;

use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function __construct(
        protected UserRepository $userRepository,
        protected ReportRepository $repository,
    ) {}

    public function leaveReport(Request $request)
    {
        try {
            $data['title'] = _trans('common.Leave Report');
            $data['collection'] = $this->repository->leaveReport($request);

            return view('reports.leave')->with($data);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function attendanceReport(Request $request)
    {
        try {
            $month = $request->month ? Carbon::createFromFormat('Y-m', $request->month) : now();

            $monthLabel = $month->format('F Y');
            $data['title'] = _trans('common.Attendance Report');
            $data['reportTitle'] = 'Attendance Report - '.$monthLabel;
            $data['generate'] = 'Generated at: '.date('d F Y, h:i A').' by '.Auth::user()->name;
            $data['employees'] = $this->repository->employees();
            $data['collection'] = $this->repository->attendanceReport($request);

            return view('reports.attendance_report')->with($data);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function attendanceReportDetail(Request $request)
    {
        try {
            $data['title'] = _trans('common.Attendance Report Details');
            $data['reportTitle'] = 'Attendance Report - '.date('F Y');
            $data['generate'] = 'Generated at: '.date('d F Y, h:i A').' by '.Auth::user()->name;
            $data['employees'] = $this->repository->employees();
            $data['collection'] = $this->repository->attendanceDetails($request);

            $data['numberOfUsers'] = $data['collection']->count();
            $data['weekendRowspan'] = 2 + $data['numberOfUsers'];

            $data['tableHeaders'] = '
                <th rowspan="2" valign="middle" class="text-center">Check In</th>
                <th rowspan="2" valign="middle" class="text-center">Check Out</th>
                <th rowspan="2" valign="middle" class="text-center">Total Hours</th>
                <th colspan="2" class="text-center">Entry</th>
                <th colspan="2" class="text-center">Exit</th>
                <th rowspan="2" valign="middle" class="text-center">Net Hours</th>
            ';

            $data['tableBodyTh'] = '
                <th class="text-center">Early</th>
                <th class="text-center">late</th>
                <th class="text-center">Early</th>
                <th class="text-center">late</th>';

            $data['chronologicalDays'] = $this->repository->processChronologicalDays($data['collection']);

            $data['employeeStats'] = $this->repository->processEmployeeStats($data['collection']);

            return view('reports.attendance_details')->with($data);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function monthlyTimeSheet(Request $request)
    {
        try {
            $data['title'] = 'Monthly Time sheet';

            $employees = $this->repository->employees();

            $data['employees'] = $employees;
            $data['departments'] = $this->repository->department();
            $data['collection'] = $this->repository->monthlyTimeSheet($request);

            $nextEmployees = $employees;

            if ($request->department_id) {
                $nextEmployees = $nextEmployees->where('department_id', $request->department_id);
            }

            $employeeIds = $nextEmployees->pluck('id')->values();

            $currentEmployeeId = $request->employee_id ?? auth()->id();
            $currentIndex = $employeeIds->search($currentEmployeeId);

            $data['nextEmployeeId'] = $employeeIds[$currentIndex + 1] ?? null;

            return view('reports.monthly_timesheet')->with($data);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function downloadPDF(Request $request)
    {
        try {
            return $this->repository->downloadPDF($request);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
