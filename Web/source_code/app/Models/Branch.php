<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends BaseModel
{
    use CompanyBranchTrait, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function users()
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public function departments()
    {
        return $this->hasMany(Department::class, 'branch_id');
    }

    public function designations()
    {
        return $this->hasMany(Designation::class, 'branch_id');
    }

    public function roles()
    {
        return $this->hasMany(Role::class, 'branch_id');
    }
}
