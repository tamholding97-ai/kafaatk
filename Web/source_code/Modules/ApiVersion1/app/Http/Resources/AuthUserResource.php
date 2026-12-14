<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AuthUserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'employee_id' => @$this->employee_id,
            'avatar' => $this->avatar,
            'department' => @$this->department->title,
            'designation' => @$this->designation->title,
            'role' => @$this->role->name,
            'gender' => $this->gender,
            'status' => $this->status,
            'job_type' => $this->job_type,
            'lang' => $this->lang,
            'manager' => @$this->manager->name,
            'token' => $this->token,
            'email_verified_at' => ! blank($this->email_verified_at),
            'time_zone' => @$this->attendanceConfig->time_zone,
        ];
    }
}
