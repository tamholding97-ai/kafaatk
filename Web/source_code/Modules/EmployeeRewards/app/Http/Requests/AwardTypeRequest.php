<?php

namespace Modules\EmployeeRewards\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AwardTypeRequest extends FormRequest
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
        $rules = [
            'name' => 'required|string|max:255',
            'duration' => 'required|numeric|min:0',
            'message' => 'nullable|string|max:1000',
            'badge_file' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'badge' => 'nullable|array',
            'badge.files' => 'nullable|array',
            'badge.files.*' => 'nullable|string',
            'badge.disk' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ];

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'name.required' => _trans('common.Name is required'),
            'name.string' => _trans('common.Name must be a string'),
            'name.max' => _trans('common.Name may not be greater than 255 characters'),
            'duration.numeric' => _trans('common.Duration must be a number'),
            'duration.min' => _trans('common.Duration must be at least 0'),
            'message.string' => _trans('common.Message must be a string'),
            'message.max' => _trans('common.Message may not be greater than 1000 characters'),
            'badge_file.file' => _trans('common.Badge file must be a file'),
            'badge_file.mimes' => _trans('common.Badge file must be an image (jpeg, png, jpg, gif, svg, webp)'),
            'badge_file.max' => _trans('common.Badge file may not be greater than 2MB'),
            'badge.array' => _trans('common.Badge must be an array'),
            'badge.files.array' => _trans('common.Badge files must be an array'),
            'badge.disk.string' => _trans('common.Badge disk must be a string'),
            'status.required' => _trans('common.Status is required'),
            'status.in' => _trans('common.Status must be either active or inactive'),
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Ensure badge is properly formatted
        if ($this->has('badge') && is_array($this->badge)) {
            $this->merge([
                'badge' => array_filter($this->badge, function ($value) {
                    return ! empty($value);
                }),
            ]);
        }
    }
}
