<?php

namespace Modules\EmployeeRewards\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AwardRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'user_id' => 'required|exists:users,id',
            'award_type_id' => 'required|exists:award_types,id',
            'date' => 'required|date',
            'description' => 'required|string|max:65535',
            'status' => 'required|in:active,hold,executed',
            'show_popup' => 'boolean',
            'expire_date' => 'nullable|date|after_or_equal:date',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'user_id.required' => _trans('common.User is required'),
            'user_id.exists' => _trans('common.Selected user is invalid'),
            'award_type_id.required' => _trans('common.Award type is required'),
            'award_type_id.exists' => _trans('common.Selected award type is invalid'),
            'date.required' => _trans('common.Date is required'),
            'date.date' => _trans('common.Date must be a valid date'),
            'description.required' => _trans('common.Description is required'),
            'description.string' => _trans('common.Description must be a string'),
            'description.max' => _trans('common.Description may not be greater than 65535 characters'),
            'status.required' => _trans('common.Status is required'),
            'status.in' => _trans('common.Status must be active, hold, or executed'),
            'show_popup.boolean' => _trans('common.Show popup must be true or false'),
            'expire_date.date' => _trans('common.Expire date must be a valid date'),
            'expire_date.after_or_equal' => _trans('common.Expire date must be after or equal to award date'),
        ];
    }
}
