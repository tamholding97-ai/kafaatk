<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Notice extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'notice_departments');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getAttachmentAttribute($value)
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (is_array($value) && isset($value['disk'], $value['file'])) {
            return tenantFileUrl($value['file'], $value['disk']);
        }

        return null;
    }

    public function getSignatureAttribute($value)
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (is_array($value) && isset($value['disk'], $value['file'])) {
            return tenantFileUrl($value['file'], $value['disk']);
        }

        return null;
    }

    public function getSignatureBase64()
    {
        $value = $this->getRawOriginal('signature');
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if (is_array($value) && isset($value['disk'], $value['file'])) {
            $path = Storage::disk($value['disk'])->path($value['file']);

            if (file_exists($path)) {
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $base64 = 'data:image/'.$type.';base64,'.base64_encode($data);

                return $base64;
            }
        }

        return null;
    }
}
