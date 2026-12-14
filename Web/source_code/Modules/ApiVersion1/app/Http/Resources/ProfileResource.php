<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'employee_id' => @$this->employee_id,
            'avatar' => $this->avatar,
            'department' => @$this->department->title,
            'designation' => @$this->designation->title,
            'role' => @$this->role->name,
            'gender' => $this->gender,
            'status' => $this->status,
            'job_type' => $this->job_type ? str_replace('_', ' ', $this->job_type) : '',
            'lang' => $this->lang,
            'manager' => @$this->manager->name,
            'time_zone' => @$this->attendanceConfig->time_zone,
            'joining_date' => @$this->salaryConfig->joining_date,
            'payroll_type' => @$this->salaryConfig->payslip_type,
            'blood_group' => @$this->personalInfo->blood_group,
            'address' => @$this->personalInfo->address,
            'duty_schedule' => @$this->attendanceConfig->dutySchedules[0]->shift.'('.formatTime(@$this->attendanceConfig->dutySchedules[0]->start_time).' - '.formatTime(@$this->attendanceConfig->dutySchedules[0]->end_time).')',
            'country' => @$this->personalInfo->country->name,
            'religion' => @$this->personalInfo->religion,
            'marital_status' => @$this->personalInfo->marital_status,
            // `?->` because personalInfo is a hasOne that is simply absent for
            // any employee created without the personal-info step. Every other
            // line here guards it; this one did not, so one missing row 500'd
            // the whole profile endpoint for that user - 20 times in two weeks.
            // formatDate(null) already returns '-', so nothing else is needed.
            'date_of_birth' => formatDate($this->personalInfo?->birth_date),
            'profile_percentage' => @$this->personalInfo->profile_percentage,
        ];
    }
}
