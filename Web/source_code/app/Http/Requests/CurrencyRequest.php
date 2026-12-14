<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CurrencyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'country_code' => ['required', 'string'],
            'name' => ['required', 'string'],
            'currency_name' => ['required', 'string'],
            'currency_code' => ['required', 'string'],
            'currency_symbol' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'country_code.required' => _trans('common.Country code is required'),
            'name.required' => _trans('common.Country name is required'),
            'currency_name.required' => _trans('common.Currency name is required'),
            'currency_code.required' => _trans('common.Currency code is required'),
            'currency_symbol.required' => _trans('common.Currency symbol is required'),
        ];
    }
}
