<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class PersonalDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Passport
            'passport_number' => ['nullable', 'string', 'max:255'],
            'passport_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'], // max:2048 = 2MB
            'passport_expire_date' => ['nullable', 'date', 'after:today'],

            // Labour Identification
            'labour_identification_number' => ['nullable', 'string', 'max:255'],
            'labour_identification_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'labour_identification_expire_date' => ['nullable', 'date', 'after:today'],

            // Social Security
            'social_security_number' => ['nullable', 'string', 'max:255'],
            'social_security_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],

            // NID Card
            'nid_card_number' => ['nullable', 'string', 'max:255'],
            'nid_card_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],

            // TIN
            'tin_number' => ['nullable', 'string', 'max:255'],
            'tin_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'profile_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
