<?php

namespace Modules\ApiVersion1\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ConfigController extends Controller
{
    public function configuration()
    {
        $user = Auth::user();

        $data = [
            'date' => Carbon::now()->format('l, d F Y'),
            'greeting_message' => $this->getGreetingMessage(),
            'time_zone' => @$user->attendanceConfig->time_zone,
            'user_avatar' => $user->avatar,
            'handsfree_settings' => $this->handsfreeSettings(),
            'attendance_methods' => $user->attendanceConfig->attendance_method,
        ];

        return successResponse('System Configuration', $data);
    }

    private function getGreetingMessage()
    {
        $hour = (int) formatTime(now(), 'H');

        if ($hour >= 5 && $hour < 12) {
            return [
                'time_of_day' => 'Morning',
                'icon' => asset('assets/images/greetings/morning.png'),
                'greeting' => 'Good Morning',
            ];
        } elseif ($hour >= 12 && $hour < 15) {
            return [
                'time_of_day' => 'Noon',
                'icon' => asset('assets/images/greetings/noon.png'),
                'greeting' => 'Good Noon',
            ];
        } elseif ($hour >= 15 && $hour < 18) {
            return [
                'time_of_day' => 'Afternoon',
                'icon' => asset('assets/images/greetings/afternoon.png'),
                'greeting' => 'Good Afternoon',
            ];
        } elseif ($hour >= 18 && $hour < 21) {
            return [
                'time_of_day' => 'Evening',
                'icon' => asset('assets/images/greetings/evening.png'),
                'greeting' => 'Good Evening',
            ];
        } else {
            return [
                'time_of_day' => 'Night',
                'icon' => asset('assets/images/greetings/night-2.png'),
                'greeting' => 'Good Night',
            ];
        }
    }

    public function handsfreeSettings()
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

        return [
            'is_enabled' => isModuleActive('AreaBasedAttendance'),
            'locations' => $locations,
        ];
    }
}
