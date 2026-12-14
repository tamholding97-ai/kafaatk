<?php

namespace App\Models;

class Promotion extends BaseModel
{
    protected $guarded = ['id'];

    // employee
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'id');
    }

    public function fromPromotion()
    {
        return $this->belongsTo(Designation::class, 'promotion_from_id', 'id');
    }

    public function toPromotion()
    {
        return $this->belongsTo(Designation::class, 'promotion_to_id', 'id');
    }
}
