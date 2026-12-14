<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Holiday extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'date' => 'date',
    ];

    /**
     * Get the departments associated with the holiday.
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'holiday_applied_departments');
    }

    /**
     * Get the holiday applied departments pivot records.
     */
    public function holidayAppliedDepartments(): HasMany
    {
        return $this->hasMany(HolidayAppliedDepartment::class);
    }

    /**
     * Scope to get holidays for a specific department
     */
    public function scopeForDepartment($query, $departmentId)
    {
        return $query->whereHas('departments', function ($q) use ($departmentId) {
            $q->where('departments.id', $departmentId);
        });
    }
}
