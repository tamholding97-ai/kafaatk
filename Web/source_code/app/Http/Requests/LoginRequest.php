<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'email' => 'required|exists:users,email',
            'password' => 'required',
            'device_uuid' => 'required',
            'remember' => 'sometimes|boolean',
        ];
    }

    // messages
    public function messages()
    {
        return [
            'email.exists' => 'The email does not exist in our records',
            'device_uuid.required' => 'The device id required',
        ];
    }
}
