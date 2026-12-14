<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class SalaryConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'payslip_type' => ['required', 'in:monthly,weekly,daily,hourly'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'gross_salary' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:bank,cash,cheque'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account' => ['nullable', 'string', 'max:255'],
            'profile_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'next_reminder_date' => ['nullable', 'date'],
        ];

        // Allowances Validation
        if ($this->has('allowances') && is_array($this->allowances)) {
            foreach ($this->allowances as $id => $a) {

                if (! isset($a['enabled']) || $a['enabled'] != 1) {
                    continue; // ignore disabled
                }

                $rules["allowances.$id.id"] = ['required', 'integer', 'exists:allowance_types,id'];

                $rules["allowances.$id.amount"] = [
                    'required',
                    'numeric',
                    'min:0',
                    isset($a['is_fixed_amount']) && $a['is_fixed_amount'] == 0 ? 'max:100' : '',
                ];
            }
        }

        // Deductions Validation
        if ($this->has('deductions') && is_array($this->deductions)) {
            foreach ($this->deductions as $id => $d) {

                if (! isset($d['enabled']) || $d['enabled'] != 1) {
                    continue;
                }

                $rules["deductions.$id.id"] = ['required', 'integer', 'exists:deduction_types,id'];

                $rules["deductions.$id.amount"] = [
                    'required',
                    'numeric',
                    'min:0',
                    isset($d['is_fixed_amount']) && $d['is_fixed_amount'] == 0 ? 'max:100' : '',
                ];
            }
        }

        if ($this->has('tax_rebates')) {
            foreach ($this->tax_rebates as $rebateId => $rebateData) {
                // Validate ID always
                $rules["tax_rebates.$rebateId.id"] = [
                    'required',
                    'integer',
                    'exists:tax_rebate_slabs,id',
                ];

                // Validate enabled flag (optional)
                $rules["tax_rebates.$rebateId.enabled"] = ['nullable', 'boolean'];

                // If enabled = 1 → amount is required
                if (isset($rebateData['enabled']) && $rebateData['enabled'] == 1) {
                    $rules["tax_rebates.$rebateId.amount"] = [
                        'required',
                        'numeric',
                        'min:0',
                    ];
                }
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'allowances.*.amount.required_if' => 'The allowance amount is required when enabled.',
            'allowances.*.amount.max' => 'The allowance percentage must not be greater than 100.',
            'deductions.*.amount.required_if' => 'The deduction amount is required when enabled.',
            'deductions.*.amount.max' => 'The deduction percentage must not be greater than 100.',
            'tax_rebates.*.amount.required' => 'The tax rebate is required.',
        ];
    }
}
