<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\Attendance\Attendance;
use App\Models\Notice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ProfileRepository
{
    public function __construct(
        protected User $userModel,
        protected UserRepository $userRepo,
        protected DepartmentRepository $department,
        protected Notice $noticeModel,
        protected Appointment $appointmentModel,
    ) {}

    public function getProfileDetail($request)
    {
        if ($request->filled('user_id')) {
            return $this->userModel->with('role:id,name', 'salaryConfig')->findOrFail($request->user_id);
        }

        return Auth::user()->load('salaryConfig');
    }

    public function getNoticeList($request)
    {
        $data = $this->noticeModel->query();

        return $data->orderBy('id', 'desc')->paginate(10);
    }

    public function getAppointmentList($request)
    {
        if ($request->filled('id')) {
            $userId = $request->id;
        } else {
            $userId = Auth::user()->id;
        }

        return $this->appointmentModel->with('createdBy', 'appointmentWith')
            ->where(function ($query) use ($userId) {
                $query->where('created_by', $userId)
                    ->orWhere('appointment_with', $userId);
            })
            ->orderBy('id', 'desc')->get();
    }

    public function attendance($userId, $count = null)
    {
        $thisMonth = Carbon::now();

        return Attendance::where('user_id', $userId)
            ->when($count, function ($query) use ($count) {
                return $query->limit($count);
            })
            ->whereMonth('date', $thisMonth->month)
            ->whereYear('date', $thisMonth->year)
            ->orderBy('date', 'desc')
            ->get();
    }
}
