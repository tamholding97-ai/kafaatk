<?php

namespace Modules\Bulletin\Models;

use App\Models\BaseModel;
use App\Traits\CompanyBranchTrait;

class Bulletin extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id'];

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
