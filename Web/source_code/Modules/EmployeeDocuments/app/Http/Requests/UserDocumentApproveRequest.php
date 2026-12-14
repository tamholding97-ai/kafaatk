<?php

namespace Modules\EmployeeDocuments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserDocumentApproveRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules()
    {
        return [
            'response_description' => 'required',
            'status' => 'required|in:approved,rejected,forward',
            'authorized_person' => 'nullable',
            'forward_person' => 'nullable',
            'note' => 'nullable',
            'document_request_id' => 'nullable',
            'user_id' => 'nullable',
            'document_type_id' => 'nullable',
            'official_seal' => 'nullable',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function messages()
    {
        return [
            'status.required' => _trans('common.Status is required'),
            'response_description.required' => _trans('common.Response description is required'),
        ];
    }
}
