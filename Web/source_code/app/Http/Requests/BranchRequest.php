<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BranchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $id = $this->id;

        return [
            'name' => ['required', "unique:branches,name,$id"],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|max:20',
            'address' => 'nullable|max:500',
            'status' => 'nullable|in:active,inactive',
            'is_main' => 'nullable|boolean',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->input('is_main') == 1 && $this->input('status') !== 'active') {
                $validator->errors()->add('status', _trans('common.Status must be active if the branch is main.'));
            }
        });
    }

    public function messages()
    {
        return [
            'name.required' => _trans('common.Name is required'),
            'name.max' => _trans('common.Name is not more than 255 characters'),
            'email.email' => _trans('common.Email must be a valid email address'),
            'email.max' => _trans('common.Email is not more than 255 characters'),
            'phone.max' => _trans('common.Phone is not more than 20 characters'),
            'address.max' => _trans('common.Address is not more than 500 characters'),
        ];
    }
}
