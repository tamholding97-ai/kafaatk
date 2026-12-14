<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalaryGenerateUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'max:255'],
            'status' => ['required', 'in:draft,approved,rejected'],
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
