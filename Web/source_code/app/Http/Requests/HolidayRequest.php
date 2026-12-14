<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HolidayRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'date' => 'required|date',
            'short_description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'departments' => 'required|array',
            'departments.*' => 'exists:departments,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'The holiday title is required',
            'date.required' => 'The holiday date is required',
            'date.date' => 'Please provide a valid date',
            'status.required' => 'The status is required',
            'departments.required' => 'Please select at least one department',
            'departments.*.exists' => 'One or more selected departments are invalid',
        ];
    }
}
