<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HolidayAppliedDepartment extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'holiday_id',
        'department_id',
    ];

    /**
     * Get the holiday that this department is applied to.
     */
    public function holiday(): BelongsTo
    {
        return $this->belongsTo(Holiday::class);
    }

    /**
     * Get the department that is applied to this holiday.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
