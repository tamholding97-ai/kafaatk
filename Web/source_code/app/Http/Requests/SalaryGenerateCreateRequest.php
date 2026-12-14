<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalaryGenerateCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'payslip_type' => ['required', 'in:daily,weekly,monthly'],
            'month' => ['required_if:payslip_type,monthly', 'date_format:Y-m'],
            'week' => ['required_if:payslip_type,weekly'],
            'date' => ['required_if:payslip_type,daily', 'date_format:Y-m-d'],
            'force_generated' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function messages()
    {
        return [
            'title.required' => _trans('common.The title field is required'),
            'status.required' => _trans('common.The status field is required'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
