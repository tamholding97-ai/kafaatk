<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class HandsfreeController extends Controller
{
    public function settings()
    {
        $user = Auth::user();
        $locations = collect($user->locationBinds ?? [])->map(function ($location) {
            return [
                'id' => $location->id,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'address' => $location->address,
                'radius' => $location->distance,
            ];
        });

        $userDutySchedule = $user->dutySchedules()->first();

        $data = [
            'is_enabled' => isModuleActive('AreaBasedAttendance'),
            'duty_schedule' => [
                'shift' => $userDutySchedule->shift,
                'start_time' => formatTime($userDutySchedule->start_time),
                'end_time' => formatTime($userDutySchedule->end_time),
            ],
            'locations' => $locations,
        ];

        return successResponse('Handsfree Settings', $data);
    }
}
