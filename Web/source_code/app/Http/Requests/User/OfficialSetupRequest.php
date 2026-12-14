<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class OfficialSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'manager_id' => 'required|exists:users,id',
            'weekends' => 'required|array',
            'holidays' => 'nullable|array',
            'time_zone' => 'required|timezone',
            'is_free_ip' => 'boolean',
            'is_free_location' => 'boolean',
            'is_live_tracking' => 'boolean',
            'ip_addresses' => 'nullable',
            'locations' => 'nullable|array',
            'profile_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
