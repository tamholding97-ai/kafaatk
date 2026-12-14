<?php

namespace App\Models;

class UserPersonalDocument extends BaseModel
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $appends = ['passport'];

    protected $casts = [
        'passport_file' => 'array',
        'labour_identification_file' => 'array',
        'social_security_file' => 'array',
        'nid_card_file' => 'array',
        'tin_file' => 'array',
    ];

    public function getPassportFileAttribute($value)
    {
        return $this->getFilePath($value);
    }

    public function getLabourIdentificationFileAttribute($value)
    {
        return $this->getFilePath($value);
    }

    public function getSocialSecurityFileAttribute($value)
    {
        return $this->getFilePath($value);
    }

    public function getNidCardFileAttribute($value)
    {
        return $this->getFilePath($value);
    }

    public function getTinFileAttribute($value)
    {
        return $this->getFilePath($value);
    }

    private function getFilePath($field)
    {
        // Decode if it's a JSON string
        if (is_string($field)) {
            $field = json_decode($field, true);
        }

        if (is_array($field) && isset($field['disk'], $field['file'])) {
            return tenantFileUrl($field['file'], $field['disk']);
        }

        return null;
    }
}
