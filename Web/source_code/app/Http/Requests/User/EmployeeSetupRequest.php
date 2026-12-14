<?php

namespace App\Http\Requests\User;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->where('company_id', getCompanyId())->ignore($this->id),
            ],
            'phone' => [
                'required',
                'max:25',
                Rule::unique('users', 'phone')->where('company_id', getCompanyId())->ignore($this->id),
            ],
            'employee_id' => [
                'required',
                Rule::unique('users', 'employee_id')->where('company_id', getCompanyId())->ignore($this->id),
            ],

            'joining_date' => 'required|date',
            'job_type' => 'required',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'duty_schedule_id' => 'required|exists:duty_schedules,id',
            'role_id' => 'required|exists:roles,id',
            'attendance_method' => 'required|array|min:1',
            'status' => ['required', Rule::in(EmployeeStatus::values())],
            'profile_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
