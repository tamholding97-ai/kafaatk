<?php

namespace App\Models;

class Termination extends BaseModel
{
    protected $guarded = ['id'];

    // employee
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'id');
    }

    public static function getTypes()
    {
        return [
            'layoff' => 'Layoff',
            'retirement' => 'Retirement',
            'insubordination' => 'Insubordination',
            'lack_of_skills' => 'Lack of Skills',
            'other' => 'Other',
        ];
    }
}
