<?php

namespace Modules\ApiVersion1\Http\Resources;

class DailyAttendanceReportResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => auth()->user()->name,
            'date' => formatDate($this->date),
            'start_time' => formatTime($this->check_in, 'g:i A'),
            'end_time' => formatTime($this->check_out, 'g:i A'),
            'worked_time' => $this->worked_time ? timeInHourMinutes($this->worked_time) : 'N/A',
        ];
    }
}
