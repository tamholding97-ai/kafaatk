<?php

namespace Modules\EmployeeDocuments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// use Modules\EmployeeDocuments\Database\Factories\UserDocumentFactory;

class UserDocument extends Model
{
    use HasFactory;

    protected $table = 'user_documents';

    protected $fillable = [
        'document_title',
        'document_number',
        'document_expiration',
        'document_request_description',
        'status_id',
        'document_request_date',
        'document_notification_date',
        'attachment_id',
        'user_id',
        'user_document_type_id',
        'company_id',
        'branch_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function documentType()
    {
        return $this->belongsTo(UserDocumentType::class);
    }
}
