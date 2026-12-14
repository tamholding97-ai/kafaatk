<?php

namespace App\Models\Leave;

use App\Models\BaseModel;
use App\Models\Department;
use App\Models\User;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveAssign extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'leave_assign_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'type_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // getEmbeddableContent method removed - will be restored when embeddings table is created

    // getEmbeddingContext method removed - will be restored when embeddings table is created
}
