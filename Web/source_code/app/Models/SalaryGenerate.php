<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Model;

class SalaryGenerate extends Model
{
    use CompanyBranchTrait;

    protected $guarded = ['id'];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }

    public function payslips()
    {
        return $this->hasMany(PaySlip::class, 'salary_generate_id', 'id');
    }
}
