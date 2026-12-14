<?php

namespace App\Repositories;

use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class EmployeeDirectoryRepository
{
    public function __construct(
        protected User $model,
        protected Designation $designationModel,
        protected Department $departmentModel,
    ) {}

    public function getPaginateData($request)
    {
        $query = $this->model->with([
            'designation',
            'department',
            'personalInfo',
            'attendanceConfig',
            'approvedLeaves' => function ($q) {
                $today = now()->toDateString();
                $q->where('status', 'approved')
                    ->whereDate('leave_from', '<=', $today)
                    ->whereDate('leave_to', '>=', $today);
            },
            'lastAttendance',
        ])
            ->isActive()
            ->companyBranchFilter();

        if ($request->search) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        if (! empty($request->department_id)) {
            $query->where('department_id', $request->department_id);
        }

        if (! empty($request->designation_id)) {
            $query->where('designation_id', $request->designation_id);
        }

        // Fetch all users first
        $users = $query->whereHas('attendanceConfig', function ($q) {
            $q->where('time_zone', '!=', '');
        })->get();

        // Transform
        $users = $users->map(function ($item) {
            $onLeave = $item->approvedLeaves->isNotEmpty();
            $attendance = $item->todayAttendance;

            if ($onLeave) {
                $status = 'on_leave';
                $statusTitle = 'On Leave';
            } elseif ($attendance) {
                $status = $attendance->status;

                $statusTitle = match ($status) {
                    'check_in' => 'Present',
                    'check_out' => 'Checked Out',
                    'break' => 'On Break',
                    default => 'Status Unknown',
                };
            } else {
                $status = 'not_checked';
                $statusTitle = 'Not Checked';
            }

            // Status sort weight
            $statusOrder = match ($status) {
                'check_in' => 1,
                'break' => 2,
                'on_leave' => 3,
                'check_out' => 4,
                default => 5,
            };

            return (object) [
                'name' => $item->name,
                'phone' => $item->phone,
                'avatar' => $item->avatar,
                'email' => $item->email,
                'designation' => optional($item->designation)->title,
                'status' => $status,
                'status_title' => $statusTitle,
                'status_order' => $statusOrder,
                'time_zone' => @$item->attendanceConfig->time_zone ?? config('app.timezone'),
                'department' => @$item->department->title ?? 'N/A',
                'employee_id' => $item->employee_id ?? 'N/A',
            ];
        });

        // Sort globally by status_order
        $users = $users->sortBy('status_order')->values();

        // Manual paginate
        $page = request()->get('page', 1);
        $perPage = $request->limit ?? 20;
        $total = $users->count();
        $start = ($page - 1) * $perPage + 1;

        // Add serial numbers after sorting
        $paged = $users->forPage($page, $perPage)->values()->map(function ($item, $key) use ($start) {
            $item->serial = $start + $key;

            return $item;
        });

        $paginated = new LengthAwarePaginator(
            $paged,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return $paginated;
    }

    // Helper for short time ago

    public function shortTimeAgo($time)
    {
        if (! $time) {
            return null;
        }

        $time = \Carbon\Carbon::parse($time);

        // Rounded seconds
        $seconds = round($time->diffInSeconds(now()));
        if ($seconds < 60) {
            return $seconds.'s ago';
        }

        // Rounded minutes
        $minutes = round($time->diffInMinutes(now()));
        if ($minutes < 60) {
            return $minutes.'m ago';
        }

        // Rounded hours
        $hours = round($time->diffInHours(now()));
        if ($hours < 24) {
            return $hours.'h ago';
        }

        // Rounded days
        $days = round($time->diffInDays(now()));

        return $days.'d ago';
    }
}
