<?php

namespace Modules\EmployeeDocuments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentRequestRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'user_document_type_id' => 'required|integer',
            'request_description' => 'nullable',
            'request_file' => 'nullable',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'user_document_type_id.required' => 'The document type field is required.',
            'user_document_type_id.integer' => 'The document type must be a valid number.',

            'request_description.nullable' => 'The request description field can be left empty.',

            'request_file.nullable' => 'The request file field can be left empty.',
        ];
    }
}
