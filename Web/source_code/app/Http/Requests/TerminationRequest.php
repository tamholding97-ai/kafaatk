<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TerminationRequest extends FormRequest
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
            'employee_id' => 'required|exists:users,id',
            'type' => 'required|string|max:255',
            'reason' => 'required|string|max:255',
            'notice_date' => 'required|date',
            'date' => 'required|date',
        ];
    }
}
