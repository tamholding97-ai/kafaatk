<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExpenseClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required',
            'category' => 'required',
            'date' => 'required|date|date_format:Y-m-d',
            'amount' => 'required|numeric',
            'payment_method' => 'required',
            'description' => 'required',
            'attachment_file' => 'nullable',
            'status' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => _trans('common.The title field is required.'),
            'category.required' => _trans('common.The category field is required.'),
            'date.required' => _trans('common.The date field is required.'),
            'date.date' => _trans('common.The date must be a valid date.'),
            'amount.required' => _trans('common.The amount field is required.'),
            'amount.numeric' => _trans('common.The amount must be a number.'),
            'payment_method.required' => _trans('common.The payment method field is required.'),
            'description.required' => _trans('common.The description field is required.'),
            'attachment_file.nullable' => _trans('common.The attachment file field is optional.'),
            'status.nullable' => _trans('common.The status field is optional.'),
        ];
    }
}
