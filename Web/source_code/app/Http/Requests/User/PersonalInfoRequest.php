<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class PersonalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048', // optional, must be an image
            'gender' => 'required',
            'country_id' => 'required|exists:countries,id',
            'address' => 'nullable|string|max:255',
            'religion' => 'nullable|string|max:100',
            'marital_status' => 'nullable',
            'blood_group' => 'nullable',
            'birth_date' => 'required|date|before:today',
            'speak_language' => 'nullable',
            'profile_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
