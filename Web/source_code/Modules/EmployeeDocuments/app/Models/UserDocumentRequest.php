<?php

namespace Modules\EmployeeDocuments\Models;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class UserDocumentRequest extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function userDocumentType()
    {
        return $this->belongsTo(UserDocumentType::class);
    }

    // request_by
    public function requestBy()
    {
        return $this->belongsTo(User::class, 'request_by')->with('designation', 'department');
    }

    // response_by
    public function responseBy()
    {
        return $this->belongsTo(User::class, 'response_by')->with('designation', 'department');
    }

    // authorized_person
    public function authorizedPerson()
    {
        return $this->belongsTo(User::class, 'authorized_person')->with('designation', 'department');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function finalApprovedBy()
    {
        return $this->belongsTo(User::class, 'final_approved_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function requestFile()
    {
        return $this->belongsTo(Upload::class, 'request_file');
    }

    public function informedTo()
    {
        return $this->belongsTo(User::class, 'informed_to', 'id');
    }

    public function getOfficialSealBase64()
    {
        $value = $this->getRawOriginal('official_seal');
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if (is_array($value) && isset($value['disk'])) {
            $filePath = null;

            // Check for 'files' array (plural) first
            if (isset($value['files']) && is_array($value['files']) && ! empty($value['files'])) {
                $filePath = $value['files'][0];
            }
            // Fallback to 'file' (singular)
            elseif (isset($value['file'])) {
                $filePath = $value['file'];
            }

            if ($filePath) {
                $path = Storage::disk($value['disk'])->path($filePath);

                if (file_exists($path)) {
                    $type = pathinfo($path, PATHINFO_EXTENSION);
                    $data = file_get_contents($path);
                    $base64 = 'data:image/'.$type.';base64,'.base64_encode($data);

                    return $base64;
                }
            }
        }

        return null;
    }
}
