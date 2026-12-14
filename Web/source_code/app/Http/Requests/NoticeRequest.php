<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NoticeRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => ['required', 'max:255'],
            'status' => ['required', 'in:active,inactive'],
            'date' => ['required'],
            'expire_date' => ['required', 'after_or_equal:date'],
            'department_ids' => ['required', 'array'],
            'department_ids.*' => ['exists:departments,id'],
            'description' => ['required'],
            'attachment' => ['nullable'],
            'signature' => ['nullable'],
        ];
    }
}
