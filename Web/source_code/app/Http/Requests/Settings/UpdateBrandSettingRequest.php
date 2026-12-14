<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateBrandSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [];

        foreach ($this->except('_token') as $key => $setting) {
            if (! isset($setting['validation'])) {
                continue;
            }

            $validationRules = explode('|', $setting['validation']);

            // Skip 'required' for file types
            if (isset($setting['type']) && $setting['type'] === 'file') {
                $validationRules = array_filter($validationRules, fn ($r) => strtolower($r) !== 'required');
            }

            $rules["{$key}.value"] = implode('|', $validationRules);
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [];

        foreach ($this->except('_token') as $key => $setting) {
            if (! isset($setting['validation'])) {
                continue;
            }

            $validationRules = explode('|', $setting['validation']);

            if (isset($setting['type']) && $setting['type'] === 'file') {
                $validationRules = array_filter($validationRules, fn ($r) => strtolower($r) !== 'required');
            }

            foreach ($validationRules as $rule) {
                $baseRule = strtolower(trim(explode(':', $rule)[0]));
                $messages["{$key}.value.$baseRule"] = $this->defaultMessage($baseRule);
            }
        }

        return $messages;
    }

    protected function defaultMessage(string $rule): string
    {
        return match ($rule) {
            'required' => _trans('common.This field is required.'),
            'numeric' => _trans('common.This field must be a number.'),
            'string' => _trans('common.This field must be a string.'),
            'email' => _trans('common.This field must be a valid email address.'),
            'min' => _trans('common.This field is too short.'),
            'max' => _trans('common.This field is too long.'),
            'in' => _trans('common.Selected value is invalid.'),
            'boolean' => _trans('common.This field must be true or false.'),
            'date' => _trans('common.This field must be a valid date.'),
            default => _trans('common.Invalid input.'),
        };
    }

    protected function failedValidation(Validator $validator)
    {
        $firstErrorKey = array_key_first($validator->errors()->getMessages());

        $baseKey = explode('.', $firstErrorKey)[0];
        $integration = $this->input("{$baseKey}.integration");

        // Redirect to the GET route, not the POST one
        $url = route('manage.integrations.view');
        $query = $integration ? "?integration={$integration}" : '';

        throw new HttpResponseException(
            redirect($url.$query)
                ->withErrors($validator)
                ->withInput()
        );
    }
}
