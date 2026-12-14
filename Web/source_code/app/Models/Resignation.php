<?php

namespace App\Models;

class Resignation extends BaseModel
{
    protected $guarded = ['id'];

    // employee
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'id');
    }
}
