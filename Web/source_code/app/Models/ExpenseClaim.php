<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseClaim extends Model
{
    protected $guarded = ['id'];

    public function getAttachmentsAttribute($value)
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (is_array($value) && isset($value['disk'], $value['file'])) {
            return tenantFileUrl($value['file'], $value['disk']);
        }

        return null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
