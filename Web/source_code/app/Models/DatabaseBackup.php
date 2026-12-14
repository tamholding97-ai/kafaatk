<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseBackup extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'size' => 'integer',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function getDownloadSizeAttribute()
    {
        if ($this->size >= 1048576) {
            return number_format($this->size / 1048576, 2).' MB';
        } elseif ($this->size >= 1024) {
            return number_format($this->size / 1024, 2).' KB';
        }

        return $this->size.' B';
    }
}
