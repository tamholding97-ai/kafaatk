<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoleRequest extends FormRequest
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
        $id = $this->route('role');

        return [
            'name' => ['required', "unique:roles,name,$id"],
            'status' => 'required',
            'permissions' => 'nullable|array',
            'app_login' => 'nullable|boolean',
            'web_login' => 'nullable|boolean',
            'apply_to_users' => 'nullable|boolean',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => _trans('common.Name is required'),
            'name.max' => _trans('common.Name is not more than 255 characters'),
            'status.required' => _trans('common.Status is required'),
        ];
    }
}
