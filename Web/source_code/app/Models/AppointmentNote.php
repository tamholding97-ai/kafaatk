<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class AppointmentNote extends BaseModel
{
    use HasFactory;

    protected $guarded = ['id'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
