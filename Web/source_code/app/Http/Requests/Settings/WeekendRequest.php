<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class WeekendRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $id = $this->route('id'); // assuming route parameter is {weekend}

        return [
            'name' => 'nullable|max:255|unique:weekends,name,'.$id,
            'is_weekend' => 'required',
        ];
    }

    public function messages()
    {
        return [
            'name.max' => _trans('common.name is not 255 characters'),
            'is_weekend.required' => _trans('common.Is weekend is required'),
        ];
    }
}
