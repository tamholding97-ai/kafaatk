<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromotionRequest extends FormRequest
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
            'promotion_from_id' => 'nullable|exists:designations,id|different:promotion_to_id',
            'promotion_to_id' => 'required|exists:designations,id|different:promotion_from_id',
            'date' => 'required|date',
            'type' => 'required|in:promotion,demotion,transfer',
        ];
    }

    public function messages(): array
    {
        return [
            'promotion_from_id.different' => 'The promotion from designation must be different from the promotion to designation.',
            'promotion_to_id.different' => 'The promotion to designation must be different from the promotion from designation.',
        ];
    }
}
