<?php

namespace Modules\ApiVersion1\Http\Resources;

class EmployeeDirectoryResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'email' => $this->email,
            'designation' => $this->designation,
            'status' => $this->status,
            'status_title' => $this->status_title,
            'status_color' => $this->getColor($this->status),
            'status_order' => $this->status_order,
            'time_zone' => $this->time_zone,
            'department' => $this->department,
            'employee_id' => $this->employee_id,
            'serial' => $this->serial,
        ];
    }

    private function getColor($status)
    {
        $color = [
            'check_in' => '0xff16b274',
            'break' => '0xff17a2b8',
            'check_out' => '0xffff991a',
            'on_leave' => '0xffff3333',
            'not_checked' => '0xffff3333',
        ];

        return $color[$status];
    }
}
