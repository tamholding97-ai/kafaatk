<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Attendance\Attendance;
use App\Models\Leave\LeaveRequest;
use App\Repositories\AttendanceRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\ApiVersion1\Http\Resources\DailyAttendanceReportResource;
use Modules\ApiVersion1\Http\Resources\MonthlyAttendanceReportResource;

class ReportController extends Controller
{
    public function __construct(
        protected AttendanceRepository $attendanceRepository,
        protected Attendance $attendanceModel,
        protected LeaveRequest $leaveRequestModel,
    ) {}

    public function dailyAttendanceReport(Request $request)
    {
        $attendances = $this->attendanceRepository->dailyAttendanceReport($request);

        $attendances = DailyAttendanceReportResource::collection($attendances);

        return successResponse('Daily Attendance Report', $attendances);
    }

    public function monthlyAttendanceReport(Request $request)
    {

        [$month, $year] = explode('-', $request->month ?? now()->format('m-Y'));
        $user = Auth::user();

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        $weekends = $user->attendanceConfig->weekends ?? [];
        $holidays = collect($user->holidays ?? []); // e.g., ['10/30/2025', '10/31/2025']

        $request->merge(['user_id' => $user->id]);

        $attendances = $this->attendanceModel
            ->where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $attendanceDates = $this->attendanceModel
            ->where('user_id', $user->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->toArray();

        $start = Carbon::createFromDate($year, $month, 1);
        $end = $start->copy()->endOfMonth();

        $user = Auth::user();
        $allDays = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (! in_array(strtolower($date->format('l')), $user->attendanceConfig->weekends)) {
                $allDays[] = $date->toDateString();
            }
        }

        $absentDays = array_diff($allDays, $attendanceDates);

        $leaves = $this->leaveRequestModel->where('status', 'approved')
            ->where('user_id', $user->id)
            ->whereBetween('leave_from', [$startOfMonth, $endOfMonth])
            ->get();

        $totalLeaveDays = 0;

        foreach ($leaves as $leave) {
            $from = Carbon::parse($leave->leave_from);
            $to = Carbon::parse($leave->leave_to);

            $from = $from->lt($startOfMonth) ? $startOfMonth : $from;
            $to = $to->gt($endOfMonth) ? $endOfMonth : $to;
            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                if (in_array(strtolower($date->format('l')), array_map('strtolower', $weekends))) {
                    continue;
                }

                if ($holidays->contains($date->format('m/d/Y'))) {
                    continue;
                }

                $totalLeaveDays++;
            }
        }

        $data = new MonthlyAttendanceReportResource([
            'attendance' => $attendances,
            'absent' => $absentDays,
            'userLeave' => $totalLeaveDays,
        ]);

        return successResponse('Monthly Attendance Report', $data);
    }
}
