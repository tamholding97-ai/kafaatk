<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\EmployeeDocuments\Entities\UserDocument;

class UserDocumentRequest extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $table = 'user_document_requests';

    public function userDocuments()
    {
        return $this->hasMany(UserDocument::class);
    }

    protected $fillable = [
        'user_id',
        'request_type',
        'request_description',
        'approved',
        'request_date',
    ];

    public function user(): BelongsTo // Typo: Missing "o" in BelongsTo
    {
        return $this->belongsTo(User::class); // Assuming 'user_id' is the default foreign key
    }
}
