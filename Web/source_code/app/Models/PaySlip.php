<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Model;

class PaySlip extends Model
{
    use CompanyBranchTrait;

    protected $table = 'pay_slips';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'allowance_summary' => 'array',
        'deduction_summary' => 'array',
        'tardy_summary' => 'array',
        'attendance_summary' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function salaryGenerate()
    {
        return $this->belongsTo(SalaryGenerate::class, 'salary_generate_id', 'id');
    }
}
