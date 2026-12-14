<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'required',
            'is_reason_required' => 'required|boolean',
            'status' => 'required',
            'discord_webhook_link' => 'nullable|url',
        ];
    }

    public function messages()
    {
        return [
            'title.required' => _trans('common.Title is required'),
            'status.required' => _trans('common.Status is required'),
            'discord_webhook_link.url' => _trans('common.Discord Webhook Link must be a valid URL'),
        ];
    }
}
