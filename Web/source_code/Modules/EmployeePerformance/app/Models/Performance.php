<?php

namespace Modules\EmployeePerformance\Models;

use App\Models\BaseModel;
use App\Models\User;
use App\Traits\CompanyBranchTrait;

class Performance extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the user that owns the Performance
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who created the Performance
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who updated the Performance
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
