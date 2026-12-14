<?php

namespace App\Models\Attendance;

use App\Models\BaseModel;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Weekend extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'is_weekend',
        'branch_id',
    ];
}
