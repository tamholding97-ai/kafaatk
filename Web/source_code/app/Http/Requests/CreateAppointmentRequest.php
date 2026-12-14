<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'appointment_with' => 'required|exists:users,id',
            'add_attendee' => 'nullable|boolean',
            'attendee_member_ids' => 'required_if:add_attendee,1|array',
            'attendee_member_ids.*' => 'required|exists:users,id',
            'date' => 'nullable|date',
            'start_time' => 'nullable',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:800',
        ];
    }

    public function messages(): array
    {
        return [
            'appointment_with.required' => _trans('common.Appointment with is required'),
            'appointment_with.exists' => _trans('common.The selected user is invalid'),
            'add_attendee.boolean' => _trans('common.Add attendee must be true or false'),
            'attendee_member_ids.required_if' => _trans('common.Attendee member is required if add attendee is checked'),
            'attendee_member_ids.array' => _trans('common.Attendee members must be an array'),
            'attendee_member_ids.*.required' => _trans('common.Each attendee member is required'),
            'attendee_member_ids.*.exists' => _trans('common.One or more selected attendees are invalid'),
            'description.string' => _trans('common.Description must be a string'),
            'description.max' => _trans('common.Description is not more than 800 characters'),
        ];
    }
}
