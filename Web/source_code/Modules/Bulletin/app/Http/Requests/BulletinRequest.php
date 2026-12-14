<?php

namespace Modules\Bulletin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulletinRequest extends FormRequest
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
            'title' => ['required'],
            'start_at' => ['required', 'date', 'before_or_equal:end_at'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
            'target_type' => ['required', 'in:all,department_wise'],
            'department_id' => ['required_if:target_type,department_wise', 'nullable', 'exists:departments,id'],
            'description' => ['nullable'],
            'status' => ['required'],
        ];
    }

    /**
     * Get custom validation messages for request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'title.required' => _trans('common.Title is required'),
            'start_at.required' => _trans('common.Start date is required'),
            'start_at.date' => _trans('common.Start date must be a valid date'),
            'start_at.before_or_equal' => _trans('common.Start date must be before or equal to End date'),
            'end_at.required' => _trans('common.End date is required'),
            'end_at.date' => _trans('common.End date must be a valid date'),
            'end_at.after_or_equal' => _trans('common.End date must be after or equal to Start date'),
            'target_type.required' => _trans('common.Target type is required'),
            'target_type.in' => _trans('common.Invalid Target Type selected'),
            'department_id.required_if' => _trans('common.Department is required when Target Type is Department Wise'),
        ];
    }
}
