<?php

namespace App\Repositories;

use App\Models\Attendance\Attendance;
use App\Models\Attendance\Weekend;
use App\Models\Holiday;
use App\Models\User;
use App\Traits\LogAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AttendanceRepository
{
    use LogAttendance;

    public function getPaginateData($request)
    {
        $departmentId = $request->department_id ?? null;
        $searchKey = $request->search ?? null;
        $paginateSize = $request->limit ?? 15;
        $startDate = $request->start_date ?? null;
        $endDate = $request->end_date ?? null;

        $attendances = Attendance::when($startDate && $endDate, fn($query) => $query->whereBetween('date', [$startDate, $endDate]))
            ->when($request->user_id, fn($query) => $query->where('user_id', $request->user_id))
            ->when($departmentId, fn($query) => $query->whereHas('user.department', fn($query) => $query->where('id', $departmentId)))
            ->when($searchKey, function ($query) use ($searchKey) {
                return $query->whereHas('user', function ($query) use ($searchKey) {
                    return $query->where(function ($query) use ($searchKey) {
                        $query->where('name', 'like', "%$searchKey%")
                            ->orWhere('employee_id', 'like', "%$searchKey%")
                            ->orWhere('email', 'like', "%$searchKey%");
                    });
                });
            })
            ->when(! hasPermission('see_others_attendance'), fn($query) => $query->where('user_id', Auth::id()))
            ->orderBy('created_at', 'desc')
            ->with([
                'user:id,name,department_id,designation_id,image,employee_id',
                'user.department:id,title',
                'user.designation:id,title',
                'user.dutySchedules',
            ])
            ->paginate($paginateSize)
            ->through(function ($data) {
                return (object) [
                    'id' => $data->id,
                    'avatar' => @$data->user->avatar,
                    'name' => @$data->user->name,
                    'user_id' => @$data->user->user_id,
                    'employee_id' => @$data->user->employee_id,
                    'designation' => @$data->user->designation->title,
                    'date' => $data->date,
                    'checkin' => formatTime($data->check_in, 'g:i A'),
                    'checkout' => formatTime($data->check_out, 'g:i A'),
                    'stay_time' => timeInHourMinutes($data->stay_time),
                    'break_time' => timeInHourMinutes($data->break_time),
                    'worked_time' => $data->worked_time ? timeInHourMinutes($data->worked_time) : 'N/A',
                    'checkin_image' => getFilePath(@$data->check_in_image),
                    'checkout_image' => getFilePath(@$data->check_out_image),
                    'checkin_info' => $data->check_in_info,
                    'checkout_info' => $data->check_out_info,
                    'checkin_status' => $data->checkin_status,
                    'checkout_status' => $data->checkout_status,
                    'duty_schedule' => @$data->user->dutySchedules?->first()?->shift ?? 'N/A',
                    'duty_schedule_start' => $data->check_in_info['schedule_start_time'] ?? 'N/A',
                    'duty_schedule_end' => $data->check_in_info['schedule_end_time'] ?? 'N/A',
                    'all' => $data,
                ];
            });

        return $attendances;
    }

    public function dailyAttendanceReport($request)
    {
        $paginateSize = $request->limit ?? 15;
        $orderBy = $request->order_by ?? 'DESC';
        $startDate = $request->start_date ?? null;
        $endDate = $request->end_date ?? null;

        $attendances = Attendance::select('id', 'user_id', 'date', 'check_in', 'check_out', 'worked_time', 'created_at')
            ->where('user_id', Auth::id())
            ->when($startDate && $endDate, fn($query) => $query->whereBetween('date', [$startDate, $endDate]))
            ->orderBy('created_at', $orderBy)
            ->with(['user:id,name'])
            ->paginate($paginateSize);

        return $attendances;
    }

    public function getAbsentUserData($request)
    {
        $departmentId = $request->department_id ?? null;
        $searchKey = $request->search ?? null;
        $paginateSize = $request->limit ?? 15;

        $startDate = Carbon::parse($request->from ?: now()->toDateString());
        $endDate = Carbon::parse($request->to ?: now()->toDateString());

        $holidays = Holiday::where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('date', [$startDate, $endDate]);
        })
            ->pluck('date')
            ->map(fn($date) => Carbon::parse($date)->toDateString())
            ->toArray();

        $weekends = Weekend::where('is_weekend', true)
            ->pluck('name')
            ->map(fn($name) => Str::lower($name))
            ->toArray();

        $dates = [];
        $currentDate = $startDate->copy();
        $today = now()->startOfDay();

        while ($currentDate->lte($endDate)) {
            // Only process dates up to today (exclude future dates)
            if ($currentDate->gt($today)) {
                $currentDate->addDay();

                continue;
            }

            $dayName = Str::lower($currentDate->translatedFormat('l'));
            $dateString = $currentDate->toDateString();

            if (! in_array($dayName, $weekends) && ! in_array($dateString, $holidays)) {
                $dates[] = $dateString;
            }
            $currentDate->addDay();
        }

        if (empty($dates)) {
            return collect();
        }

        $data = User::query()
            ->with(['department:id,title', 'designation:id,title', 'dutySchedules'])
            ->where('status', 'permanent')
            ->companyBranchFilter()
            ->when($searchKey, fn($q) => $q->where('name', 'like', '%' . $searchKey . '%'))
            ->when($departmentId, fn($q) => $q->where('department_id', $departmentId))
            ->whereDoesntHave('leaveRequests', function ($q) use ($dates) {
                $q->where(function ($query) use ($dates) {
                    foreach ($dates as $date) {
                        $query->orWhere(function ($q) use ($date) {
                            $q->whereDate('leave_from', '<=', $date)
                                ->whereDate('leave_to', '>=', $date);
                        });
                    }
                })
                    ->whereIn('status', ['approved', 'referred']);
            })
            ->whereDoesntHave('attendances', function ($q) use ($dates) {
                $q->whereIn('date', $dates);
            })
            ->select('id', 'department_id', 'designation_id', 'name', 'employee_id', 'image')
            ->orderBy('name', 'asc')
            ->get();

        $absentUsers = collect();
        foreach ($data as $user) {
            foreach ($dates as $date) {
                $hasAttendance = $user->attendances()->where('date', $date)->exists();

                $hasLeave = $user->leaveRequests()
                    ->whereDate('leave_from', '<=', $date)
                    ->whereDate('leave_to', '>=', $date)
                    ->whereIn('status', ['approved', 'referred'])
                    ->exists();

                if (! $hasAttendance && ! $hasLeave) {
                    $absentUsers->push((object) [
                        'id' => $user->id,
                        'date' => $date,
                        'name' => $user->name,
                        'avatar' => $user->avatar,
                        'employee_id' => $user->employee_id ?? '',
                        'department' => @$user->department->title,
                        'designation' => @$user->designation->title,
                        'duty_schedule' => @$user->dutySchedules?->first()?->shift ?? 'N/A',
                        'duty_schedule_start' => @$user->dutySchedules?->first()?->start_time ?? '',
                        'duty_schedule_end' => @$user->dutySchedules?->first()?->end_time ?? '',
                    ]);
                }
            }
        }

        $page = request('page', 1);
        $offset = ($page - 1) * $paginateSize;

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $absentUsers->slice($offset, $paginateSize)->values(),
            $absentUsers->count(),
            $paginateSize,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public function checkIn($request)
    {
        $this->syncAttendance('check_in', $request);
    }

    public function breakStart($request = null)
    {
        $this->syncAttendance('break', $request);
    }

    public function breakEnd($request)
    {
        $this->syncAttendance('back', $request);
    }

    public function checkOut($request)
    {
        $this->syncAttendance('check_out', $request);
    }
}
