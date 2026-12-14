<?php

namespace Modules\EmployeeDocuments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules()
    {
        switch ($this->method()) {
            case 'GET':
            case 'DELETE':

                return [];

            case 'POST':
                return [
                    'name' => 'required|max:255|unique:user_document_types,name',
                    'status' => 'required|string',
                    'request_template' => 'nullable|string',
                    'response_template' => 'nullable|string',
                ];

            case 'PUT':

                return [
                    'name' => 'required|max:255|unique:user_document_types,name,'.$this->id,
                    'status' => 'required|string',
                    'request_template' => 'nullable|string',
                    'response_template' => 'nullable|string',
                ];

            default:
                break;
        }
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
            'name.required' => _trans('common.Document type is required'),
            'name.max' => _trans('common.Document type not greater than 255'),
            'name.unique' => _trans('common.Document type is already in use'),
            'status.required' => _trans('common.Status is required'),
            'status.integer' => _trans('common.Status must be a valid selection'),
        ];
    }
}
