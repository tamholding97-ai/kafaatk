<?php

namespace App\Models;

use Modules\Payroll\Models\AllowanceType;
use Modules\Payroll\Models\DeductionType;

class SalaryConfiguration extends BaseModel
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'allowances' => 'array',
        'deductions' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAllowanceDetailsAttribute()
    {
        if (! $this->allowances || ! is_array($this->allowances)) {
            return [];
        }

        $allowanceIds = collect($this->allowances)->pluck('id')->filter()->unique()->toArray();

        $types = AllowanceType::whereIn('id', $allowanceIds)->get()->keyBy('id');

        return collect($this->allowances)->map(function ($item) use ($types) {
            $type = $types->get($item['id']);

            return [
                'type' => $type,
                'is_fixed' => $item['is_fixed'] ?? false,
                'percentage_of_basic' => $item['percentage_of_basic'] ?? null,
                'amount' => $item['amount'] ?? null,
            ];
        })->values();
    }

    public function getDeductionDetailsAttribute()
    {
        if (! $this->deductions || ! is_array($this->deductions)) {
            return [];
        }

        $deductionIds = collect($this->deductions)->pluck('id')->filter()->unique()->toArray();

        $types = DeductionType::whereIn('id', $deductionIds)->get()->keyBy('id');

        return collect($this->deductions)->map(function ($item) use ($types) {
            $type = $types->get($item['id']);

            return [
                'type' => $type,
                'is_fixed' => $item['is_fixed'] ?? false,
                'amount' => $item['amount'] ?? null,
            ];
        })->values();
    }
}
