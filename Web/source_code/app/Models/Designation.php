<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Designation extends BaseModel
{
    use CompanyBranchTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'id',
        'company_id',
        'title',
        'status',
    ];
}
