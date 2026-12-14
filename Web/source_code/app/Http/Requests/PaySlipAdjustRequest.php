<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaySlipAdjustRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titles' => ['nullable', 'array'],
            'titles.*' => ['required_with:amounts.*', 'string', 'max:255'],
            'amounts' => ['nullable', 'array'],
            'amounts.*' => ['required_with:titles.*', 'numeric', 'min:1'],
            'adjust_types' => ['nullable', 'array'],
            'adjust_types.*' => ['nullable'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
