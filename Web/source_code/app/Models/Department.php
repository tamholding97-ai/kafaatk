<?php

namespace App\Models;

use App\Models\Leave\LeaveAssign;
use App\Models\Leave\LeaveType;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Department extends BaseModel
{
    use CompanyBranchTrait, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    protected static function booted()
    {
        static::created(function ($department) {
            LeaveAssign::create([
                'department_id' => $department->id,
                'type_id' => LeaveType::where('name', 'Unpaid Leave')->first()?->id, // or set default or dynamic value
                'days' => 365,
                'created_by' => Auth::user()->id ?? 1,
                'updated_by' => Auth::user()->id ?? 1,
                'company_id' => $department->company_id,
                'branch_id' => $department->branch_id,
            ]);
        });

        static::deleting(function ($department) {
            LeaveAssign::where('department_id', $department->id)->delete();
        });
    }

    public function isHoliday($date = null)
    {
        return $this->holidays()->where('date', $date)->exists();
    }

    /**
     * Get the holidays associated with this department.
     */
    public function holidays(): BelongsToMany
    {
        return $this->belongsToMany(Holiday::class, 'holiday_applied_departments');
    }

    // getEmbeddableContent method removed - will be restored when embeddings table is created

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'department_id', 'id')->isActive();
    }

    public function leaveAssigns(): HasMany
    {
        return $this->hasMany(LeaveAssign::class, 'department_id', 'id');
    }
}
