<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DutyScheduleRequest extends FormRequest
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
            'shift' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'checkin_consider_time' => 'nullable|numeric',
            'checkout_consider_time' => 'nullable|numeric',
            'max_over_time' => 'nullable|numeric|min:0',
            'early_checkin_buffer' => 'nullable|numeric|min:0',
            'end_on_same_date' => 'nullable|boolean',
            'status' => 'required',
            'is_tardy_applicable' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'start_time.required',
            'start_time.date_format' => 'The start time must be in the format HH:MM.',
            'end_time.required',
            'end_time.date_format' => 'The end time must be in the format HH:MM.',
            'consider_time.numeric' => 'The consider time must be a number.',
            'max_over_time.numeric' => 'The max over time must be a number.',
            'max_over_time.min' => 'The max over time must be at least 0.',
            'early_checkin_buffer.numeric' => 'The early check-in buffer must be a number.',
            'early_checkin_buffer.min' => 'The early check-in buffer must be at least 0.',
            'status.required' => 'The status field is required.',
            'is_tardy_applicable.required' => 'The is tardy applicable field is required.',
            'is_tardy_applicable.boolean' => 'The is tardy applicable field must be true or false.',
        ];
    }
}
