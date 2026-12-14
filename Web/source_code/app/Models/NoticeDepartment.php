<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NoticeDepartment extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $fillable = ['noticeable_id', 'noticeable_type', 'department_id'];

    public function noticeable()
    {
        return $this->morphTo();
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
