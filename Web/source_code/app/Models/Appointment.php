<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function appointmentWith(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appointment_with');
    }

    public function notes()
    {
        return $this->hasMany(AppointmentNote::class, 'appointment_id', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
