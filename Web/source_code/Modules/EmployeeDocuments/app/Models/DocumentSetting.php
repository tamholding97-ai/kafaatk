<?php

namespace Modules\EmployeeDocuments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentSetting extends Model
{
    use HasFactory;

    protected $table = 'document_settings';

    protected $fillable = [
        'key',
        'value',
        'status_id',
        'company_id',
        'branch_id',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompany($query, $company_id)
    {
        return $query->where('company_id', $company_id);
    }

    public function scopeBranch($query, $branch_id)
    {
        return $query->where('branch_id', $branch_id);
    }

    public function scopeKey($query, $key)
    {
        return $query->where('key', $key);
    }

    public function scopeValue($query, $value)
    {
        return $query->where('value', $value);
    }

    public function scopeCompanyBranch($query, $company_id, $branch_id)
    {
        return $query->where('company_id', $company_id)->where('branch_id', $branch_id);
    }
}
