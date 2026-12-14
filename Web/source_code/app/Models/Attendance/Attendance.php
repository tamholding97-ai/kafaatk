<?php

namespace App\Models\Attendance;

use App\Models\BaseModel;
use App\Models\User;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Modules\Tardy\Models\TardyRecord;

class Attendance extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id'];

    /*
     * The six duration columns are NOT cast.
     *
     * They hold elapsed time, not a time of day, and they were cast
     * `datetime:H:i:s` - which cannot represent 24 hours or more. Any
     * attendance left open for a day produced a duration like "27:29:00" from
     * minToTimeString(), and Eloquent then handed that to
     * Carbon::parse() while saving:
     *
     *     Could not parse '27:29:00': Failed to parse time string
     *     at position 0 (2): Unexpected character
     *
     * That threw a 500 out of finalizeAttendance(), so an attendance open for
     * more than 24 hours could never be closed - not by the employee, and not
     * by CloseStaleAttendance or ScheduleAutoCheckoutJobs either, since they
     * run through the same path. The row stayed open and kept growing, so the
     * failure was permanent rather than transient.
     *
     * MySQL TIME holds up to 838:59:59, so the column was always fine; only
     * the cast was wrong. Read back as a plain "HH:MM:SS" string, which
     * timeInHourMinutes() already accepts (helpers.php checks for Carbon and
     * falls through to explode()), and which now renders 27 hours correctly
     * instead of crashing.
     */
    protected $casts = [
        'check_in_info' => 'array',
        'check_out_info' => 'array',
        'attendance_log' => 'array',
    ];

    protected static function booted()
    {
        static::saved(function ($attendance) {
            static::clearUserAttendanceCache($attendance);
        });

        static::deleted(function ($attendance) {
            static::clearUserAttendanceCache($attendance);
        });
    }

    protected static function clearUserAttendanceCache($attendance)
    {
        $baseKey = 'user_attendance_'.$attendance->user_id;
        $specificKey = $baseKey.'_'.$attendance->date;

        Cache::forget($baseKey);
        Cache::forget($specificKey);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DutySchedule::class, 'duty_schedule_id');
    }

    public function tardyRecords(): HasMany
    {
        return $this->hasMany(TardyRecord::class, 'attendance_id', 'id');
    }

    public function scopeToday($query)
    {
        return $query->where('date', date('Y-m-d'));
    }

    public function scopeAutoCheckOut($query)
    {
        return $query->whereNotNull('check_in')
            ->whereIn('status', ['check_in', 'break'])
            ->where(function ($query) {
                $query->whereNull('check_in_info->auto_check_out_time')
                    ->orWhere('check_in_info->auto_check_out_time', '>=', now()->toDateTimeString());
            })
            ->latest('id');
    }

    public function scopeIsInSchedule($query)
    {
        return $query->whereIn('status', ['check_in', 'check_out', 'break'])
            ->where('check_in_info->auto_check_out_time', '>=', now()->toDateTimeString())
            ->where('check_in_info->schedule_start_time', '<=', now()->toDateTimeString());
    }
}
