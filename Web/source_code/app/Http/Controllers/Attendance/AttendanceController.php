<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Attendance\Attendance;
use App\Models\Attendance\UserDutySchedule;
use App\Models\User;
use App\Repositories\AttendanceRepository;
use App\Repositories\DepartmentRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceRepository $attendanceRepo,
        protected DepartmentRepository $departmentModel,
        protected UserDutySchedule $userDutyScheduleModel
    ) {}

    public function index(Request $request)
    {
        $data['checkbox'] = true;
        $data['title'] = _trans('common.Present Attendance list');
        $data['collections'] = $this->attendanceRepo->getPaginateData($request);
        $data['departments'] = $this->departmentModel->getActiveAll();

        return view('attendance.index', compact('data'));
    }

    public function absentList(Request $request)
    {
        $data['checkbox'] = true;
        $data['title'] = _trans('common.Absent Attendance list');
        $data['collections'] = $this->attendanceRepo->getAbsentUserData($request);
        $data['departments'] = $this->departmentModel->getActiveAll();

        return view('attendance.absent-user', compact('data'));
    }

    public function checkinModal()
    {
        try {
            $data['title'] = _trans('common.Check In');
            $data['todayAttendance'] = Attendance::whereDate('date', now()->toDateString())
                ->where('user_id', Auth::id())
                ->first();

            return view('attendance.check-in-modal', $data);
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function checkin(Request $request)
    {
        try {
            /*
             * The photo, when this employee's method requires one.
             *
             * The web had NO server-side check at all - the modal captured a
             * selfie, but attendance.js does
             *
             *     if (selfieFile) formData.append('selfie_image', selfieFile);
             *
             * so a denied camera, a failed capture, or a hand-made POST simply
             * submitted without a photo and was accepted. Enforcement on the
             * mobile API alone left the browser as an open bypass, which is how
             * a selfie-based employee ended up with a photo-less check-in on
             * 8 August while enforcement was on.
             */
            $request->validate(
                ['selfie_image' => \App\Support\SelfieAttendance::rules()],
                \App\Support\SelfieAttendance::messages('check in'),
            );

            $this->attendanceRepo->checkIn($request);

            return successResponse('Check in successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function checkOutModal()
    {
        try {
            $data['title'] = _trans('common.Check Out');

            $data['todayAttendance'] = Attendance::whereDate('date', now()->toDateString())
                ->where('user_id', Auth::id())
                ->first();

            if (! $data['todayAttendance']) {
                throwException('Attendance not found', 404);
            }

            return view('attendance.check-in-modal', $data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function checkOut(Request $request)
    {
        try {
            // Same rule as check-in: enforcing one end only would leave half
            // the day's record unproven.
            $request->validate(
                ['selfie_image' => \App\Support\SelfieAttendance::rules()],
                \App\Support\SelfieAttendance::messages('check out'),
            );

            $this->attendanceRepo->checkOut($request);

            return successResponse('Check Out Successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function manualCreate()
    {
        $data['title'] = _trans('common.Manual Attendance');
        $data['employees'] = User::isActive()->select('id', 'name', 'employee_id', 'department_id')
            ->where('company_id', getCompanyId())
            ->where('branch_id', getBranchId())
            ->with(['department:id,title'])
            ->get();

        return view('attendance.manual-create', compact('data'));
    }

    public function manualCheckIn(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'checkin_date' => 'required|date|before_or_equal:today',
            'check_in_time' => 'required|date_format:H:i',
        ]);

        try {
            $request->merge([
                'time' => $request->check_in_time,
                'date' => $request->checkin_date,
                'manual_attendance' => true,
            ]);

            $this->attendanceRepo->checkIn($request);

            return redirect()->back()->withSuccess('Check in successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function manualCheckOut(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'checkout_date' => 'required|date|before_or_equal:today',
            'check_out_time' => 'required|date_format:H:i',
        ]);

        try {
            $request->merge([
                'time' => $request->check_out_time,
                'date' => $request->checkout_date,
                'manual_attendance' => true,
            ]);

            $this->attendanceRepo->checkOut($request);

            return redirect()->back()->withSuccess('Check out successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function manualBreak(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date|before_or_equal:today',
            'break_in_time' => 'required|date_format:H:i',
            'break_out_time' => 'required|date_format:H:i|after:break_in_time',
        ]);

        try {
            // Normalize request times
            $breakIn = Carbon::createFromFormat('H:i', $request->break_in_time)->format('H:i:s');
            $breakOut = Carbon::createFromFormat('H:i', $request->break_out_time)->format('H:i:s');

            // Get attendance record for this user/date
            $attendance = Attendance::where('user_id', $request->user_id)
                ->whereDate('date', rollbackDate($request->date.' '.$request->break_in_time, 'Y-m-d'))
                ->first();

            if (! $attendance) {
                return redirect()->back()
                    ->withError(_trans('common.Attendance not found'))
                    ->withInput();
            }

            if ($attendance->attendance_log) {
                $logs = $attendance->attendance_log;

                if (is_string($logs)) {
                    $logs = json_decode($logs, true);
                }

                $logs = $logs ?? [];

                foreach ($logs as $log) {
                    $logStart = Carbon::createFromFormat('H:i:s', $log['start_time']);
                    $logEnd = Carbon::createFromFormat('H:i:s', $log['end_time']);

                    // swap if bad data (start > end)
                    if ($logStart->gt($logEnd)) {
                        [$logStart, $logEnd] = [$logEnd, $logStart];
                    }

                    $newStart = Carbon::parse(rollbackDate($request->date.' '.$breakIn, 'Y-m-d H:i:s'));
                    $newEnd = Carbon::parse(rollbackDate($request->date.' '.$breakOut, 'Y-m-d H:i:s'));

                    if ($newStart->lt($logEnd) && $newEnd->gt($logStart)) {
                        $breakStart = formatTime($logStart);
                        $breakEnd = formatTime($logEnd);

                        return redirect()->back()
                            ->withError("Break already exists from $breakStart to $breakEnd.")
                            ->withInput();
                    }
                }
            }

            // Break start
            $request->merge([
                'time' => $request->break_in_time,
                'date' => rollbackDate($request->date.' '.$request->break_in_time, 'Y-m-d'),
                'manual_attendance' => true,
            ]);

            $this->attendanceRepo->breakStart($request);

            // Break end
            $request->merge([
                'time' => $request->break_out_time,
                'date' => rollbackDate($request->date.' '.$request->break_out_time, 'Y-m-d'),
                'manual_attendance' => true,
            ]);

            $this->attendanceRepo->breakEnd($request);

            return redirect()->back()->withSuccess('Break added successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function breakStart(Request $request)
    {
        try {
            $this->attendanceRepo->breakStart($request);

            session()->put('break_start', now());

            return successResponse('Break Started');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function breakEnd(Request $request)
    {
        try {
            $this->attendanceRepo->breakEnd($request);

            session()->forget('break_start');

            return successResponse('Break End Successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
