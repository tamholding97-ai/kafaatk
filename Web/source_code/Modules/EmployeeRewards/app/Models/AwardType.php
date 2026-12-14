<?php

namespace Modules\EmployeeRewards\Models;

use App\Models\BaseModel;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AwardType extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'badge' => 'json',
    ];

    protected $hidden = ['badge'];

    /**
     * Get the awards for the award type
     */
    public function awards()
    {
        return $this->hasMany(Award::class);
    }
}
