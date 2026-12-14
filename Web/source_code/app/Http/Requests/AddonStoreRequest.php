<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddonStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'addon_file' => 'required|file|mimes:zip',
        ];
    }
}
