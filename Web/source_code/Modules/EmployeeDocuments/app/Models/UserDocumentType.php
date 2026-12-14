<?php

namespace Modules\EmployeeDocuments\Models;

use App\Models\User;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDocumentType extends Model
{
    use CompanyBranchTrait, HasFactory;

    protected $fillable = [
        'name',
        'request_template',
        'response_template',
        'status',
        'company_id',
        'branch_id',
        'created_by',
        'updated_by',
    ];

    public function documents()
    {
        return $this->hasMany(UserDocument::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
