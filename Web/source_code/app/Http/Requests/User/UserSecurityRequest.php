<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserSecurityRequest extends FormRequest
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
            'email' => 'required|email|max:255',
            'email' => Rule::unique('users')->ignore(Auth::id()),
            'old_password' => 'required|max:255',
            'password' => 'required|different:old_password',
            'password' => 'required|required_with:password_confirmation|same:password_confirmation|min:8|confirmed',
            'password_confirmation' => 'required',
        ];
    }

    public function messages()
    {
        return [
            'email.required' => _trans('common.Email is required'),
            'email.email' => _trans('common.Provide Right Email address'),
            'email.unique' => _trans('common.Provide Unique Email address'),
            'old_password.required' => _trans('common.Old password is required'),
            'email.max' => _trans('common.Email is not allowed more than 255 characters'),
            'password.required' => _trans('common.Password is required'),
            'password.min' => _trans('common.Password required minimum 8 character'),
            'password.same' => _trans('common.Password & confirmation password must be same'),
            'password_confirmation.required' => _trans('common.Password confirmation is required'),
            'password.different' => _trans('common.Password & old password are same'),
        ];
    }
}
