<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Language extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = [];

    public function getIsRtlAttribute()
    {
        if ($this->rtl == 1) {
            return '<i class="las la-check text-success"></i>';
        } else {
            return '<i class="las la-times text-danger"></i>';
        }
    }

    public function getIsActiveAttribute()
    {
        if ($this->status == 1) {
            return '<small class="tyne-badge" variant="success">'._trans('common.Active').'</small>';
        } else {
            return '<small class="badge badge-danger">'._trans('common.Inactive').'</small>';
        }
    }
}
