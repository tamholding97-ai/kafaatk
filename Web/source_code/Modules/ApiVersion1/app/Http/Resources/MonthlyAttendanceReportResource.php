<?php

namespace Modules\ApiVersion1\Http\Resources;

class MonthlyAttendanceReportResource extends BaseResource
{
    public function toArray($request)
    {
        $attendances = collect($this->resource['attendance']);
        $absent = collect($this->resource['absent']);
        $userLeave = $this->resource['userLeave'];

        return [
            'working_days' => $attendances->count(),
            'on_time' => $attendances->where('checkin_status', 'on_time')->count(),
            'late' => $attendances->where('checkin_status', 'late')->count(),
            'left_timely' => $attendances->where('checkout_status', 'left_timely')->count(),
            'left_early' => $attendances->where('checkout_status', 'left_early')->count(),
            'left_later' => $attendances->where('checkout_status', 'left_later')->count(),
            'on_leave' => $userLeave,
            'absent' => $absent->count(),
        ];
    }
}
