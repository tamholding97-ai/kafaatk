<?php

namespace App\Traits;

use App\Events\TodayActivity;
use App\Models\Attendance\Attendance;
use App\Models\User;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\AreaBasedAttendance\Models\LocationBind;
use Modules\IpBasedAttendance\Models\IpSetup;
use Modules\IpBasedAttendance\Models\UserIpBind;
use Modules\LiveTracking\Models\LiveLocation;
use Modules\QrBasedAttendance\Models\QrCode;
use Modules\SocialNotify\Jobs\SocialNotifyJob;
use Modules\Tardy\Repositories\TardyRecordRepository;

trait LogAttendance
{
    protected $now = null;

    protected $user = null;

    protected $attendance = null;

    public function syncAttendance($type, $request = null, $title = null, $reason = null)
    {
        return DB::transaction(function () use ($type, $request, $title, $reason) {
            if (! empty($request->utc_date) && ! empty($request->utc_time)) {
                // Client-supplied UTC, from the mobile or web app. Bounded
                // rather than trusted - see resolveClientTimestamp().
                $this->now = $this->resolveClientTimestamp(
                    $request->utc_date.' '.$request->utc_time,
                    $request->user_id ?? Auth::id()
                );
            } elseif (! empty(@$request->date) && ! empty(@$request->time)) {
                // if manual date time provided
                $this->now = rollbackDate($request->date.' '.$request->time);
            } else {
                // current time, mainly work for regular checkin
                $this->now = now();
            }

            $this->user = $request->user_id ? User::find($request->user_id) : Auth::user();

            /*
             * Fail closed on a missing employee instead of dereferencing null.
             *
             * User uses SoftDeletes, so an employee deleted mid-shift makes
             * User::find() return null while their attendance row still exists
             * and is still open. Every line below reads $this->user, so this
             * surfaced as "Attempt to read property branch_id on null" - and
             * inside ScheduleAutoCheckoutJobs, which maps over a whole shift,
             * that abandoned every remaining employee in the same shift.
             */
            if (! $this->user) {
                throwException(_trans('common.Employee not found!'));
            }

            if ($this->user->branch_id !== getBranchId()) {
                throwException(_trans('common.You can\'t give attendance from another branch.'));
            }

            if (isModuleActive('QrBasedAttendance') && $request->qr_value) {
                $this->verifyQrCode($request);
            }

            if ($type != 'check_in') {
                $date = $this->getAttendanceDate($this->user->dutySchedules->first());

                $hasManualAttendance = isset($request->manual_attendance) && $request->manual_attendance;

                $operator = $hasManualAttendance ? '=' : '<=';

                $this->attendance = Attendance::where('user_id', $this->user->id)
                    ->where('date', $operator, $date)
                    ->whereNotNull('check_in')
                    ->when(! $hasManualAttendance, fn ($query) => $query->whereNull('check_out'))
                    ->latest('id')
                    ->first();

                if (! $this->attendance) {
                    throwException(_trans('common.Attendance not found!'));
                }
            }

            $response = match ($type) {
                'check_in' => $this->handleCheckIn($request),
                'break' => $this->handleBreak($this->attendance, $title, $reason),
                'back' => $this->handleBack($this->attendance),
                'check_out' => $this->handleCheckOut($this->attendance, $request),
                'auto_check_out' => $this->autoCheckOut($request),
                default => null,
            };

            if (in_array($type, ['break', 'back', 'check_out'])) {
                $this->finalizeAttendance($type, $this->attendance, null, $request);
            }

            if (isModuleActive('SocialNotify') && ! $request->manual_attendance) {
                SocialNotifyJob::dispatch($type, $this->user, $this->attendance, $request->reason);
            }

            // Broadcast event
            try {
                broadcast(new TodayActivity)->toOthers();
            } catch (Exception $e) {
                Log::info('Broadcast failed: '.$e->getMessage());
            }

            return $response;
        });
    }

    public function getAttendanceDate($dutySchedule, $customNow = null)
    {
        $now = $customNow ?? $this->now;
        $shiftStart = $dutySchedule->start_time;
        $shiftEnd = $dutySchedule->end_time;
        $maxOvertimeMin = $dutySchedule->max_over_time;
        $earlyCheckinBuffer = $dutySchedule->early_checkin_buffer ?? 0; // new buffer in minutes
        $endOnSameDay = $dutySchedule->end_on_same_date;

        if ($endOnSameDay) {
            return $now->format('Y-m-d');
        }

        $nowTime = Carbon::parse($now);

        // Assume shift is scheduled for the same date as $now
        $baseDate = $nowTime->format('Y-m-d');

        $shiftStartDateTime = Carbon::parse("{$baseDate} {$shiftStart}");
        $shiftEndDateTime = Carbon::parse("{$baseDate} {$shiftEnd}");

        // If shift crosses midnight (e.g., 23:00 - 07:00), add 1 day to end
        if ($shiftEndDateTime <= $shiftStartDateTime) {
            $shiftEndDateTime->modify('+1 day');
        }

        // Extend shift end by max overtime
        $maxEndTime = clone $shiftEndDateTime;
        $maxEndTime->modify("+{$maxOvertimeMin} minutes");

        // Adjust shift start by early check-in buffer
        $earlyCheckinStart = (clone $shiftStartDateTime)->modify("-{$earlyCheckinBuffer} minutes");

        // If now is before early check-in window, assume it belongs to previous day's shift
        if ($nowTime < $earlyCheckinStart) {
            $shiftStartDateTime->modify('-1 day');

            return $shiftStartDateTime->format('Y-m-d');
        }

        // If now is within early check-in window to max end time, return shift start date
        if ($nowTime <= $maxEndTime) {
            return $shiftStartDateTime->format('Y-m-d');
        }

        // Otherwise, belongs to next day's shift
        return $shiftStartDateTime->modify('+1 day')->format('Y-m-d');
    }

    protected function handleCheckIn($request = null)
    {
        $dutySchedule = $this->user->dutySchedules()?->first();
        $today = $this->getAttendanceDate($dutySchedule);
        $getCheckinStatus = $this->checkInStatus($dutySchedule, $today);
        $checkInStatus = $getCheckinStatus['checkin_status'];
        $lateDuration = $getCheckinStatus['late_duration'];
        $userAddress = getUserAddress($request->latitude, $request->longitude);

        if (! $dutySchedule) {
            throwException('Your are not assigned to any schedule!');
        }

        // Store live location data
        if (isModuleActive('LiveTracking') && $this->user->attendanceConfig?->is_live_tracking) {
            LiveLocation::updateOrCreate(
                ['user_id' => $this->user->id],
                [
                    'latitude' => $request->latitude,
                    'longitude' => $request->longitude,
                    'address' => $userAddress,
                ]
            );
        }

        if (! $request->date) {
            // Auto check out previous day
            $this->autoCheckOut($request);

            $hasAttendance = Attendance::where('user_id', $this->user->id)
                ->where('check_in_info->auto_check_out_time', '>=', $this->now->toDateTimeString())
                ->latest('id')
                ->first();

            // Check if already checked in
            if ($hasAttendance) {
                $this->attendance = $hasAttendance;
                $checkOutTime = Carbon::parse($hasAttendance->check_out);
                $now = $this->now;

                // If the difference between now and last check_out is less than or equal to 10 seconds, skip break handling
                $shouldSkipBreak = $checkOutTime->diffInSeconds($now) <= 10;

                $hasAttendance->check_out = null;
                $hasAttendance->checkout_status = null;
                $hasAttendance->early_exit_duration = null;
                $hasAttendance->check_out_info = null;
                $hasAttendance->status = 'check_in';
                $hasAttendance->save();

                if (! $shouldSkipBreak) {
                    // Start break from last check out time
                    $this->now = $checkOutTime;
                    $this->handleBreak($hasAttendance, null, 'Check out converted into break');

                    // End break by current time
                    $this->now = $now;
                    $this->handleBack($hasAttendance);
                }

                $this->finalizeAttendance('back', $hasAttendance, null, $request);

                return true;
            }
        } else {
            // Check for manual check in then overwrite
            $hasAttendance = Attendance::where('user_id', $this->user->id)
                ->where('date', $this->getAttendanceDate($dutySchedule))
                ->latest('id')
                ->first();

            if ($hasAttendance) {
                $this->attendance = $hasAttendance;
                $checkinInfo = $hasAttendance->check_in_info;
                $checkinInfo['is_manual'] = true;
                $checkinInfo['manual_checkin_by'] = Auth::user()->name.' | '.Auth::user()->employee_id;

                $hasAttendance->check_in_info = $checkinInfo;
                $hasAttendance->check_in = $this->now;
                $hasAttendance->checkin_status = $checkInStatus;
                $hasAttendance->late_duration = $lateDuration;
                $hasAttendance->save();
                $this->finalizeAttendance('check_in', $hasAttendance, null, $request);

                return true;
            }
        }

        $attendanceConfig = $this->user->attendanceConfig;

        if (! $this->scheduleExist($dutySchedule, $this->now->format('H:i:s'))) {
            throwException(__('You do not have any schedule now. Allowed time is from :from to :to. UTC Time :utcfrom - :utcto & now - :now. now() - :nowfun', [
                'from' => formatTime(Carbon::parse($dutySchedule->start_time)->subMinutes($dutySchedule->early_checkin_buffer)),
                'to' => formatTime($dutySchedule->end_time),
                'utcfrom' => $dutySchedule->start_time,
                'utcto' => $dutySchedule->end_time,
                'now' => $this->now,
                'nowfun' => now(),
            ]));
        }

        // Check location
        if (isModuleActive('AreaBasedAttendance') && ! $attendanceConfig->is_free_location && ! $this->isLocationAllowed($request)) {
            throwException('Your location is not valid!');
        }

        // Check ip
        if (isModuleActive('IpBasedAttendance') && ! $attendanceConfig->is_free_ip && ! $this->isIpAllowed()) {
            throwException('Your ip address is not valid!');
        }

        // Check weekend
        if ($this->isWeekend($attendanceConfig->weekends)) {
            throwException('Today is a weekend!');
        }

        // Check holiday
        if ($this->user->department?->isHoliday($today)) {
            throwException('Today is a holiday!');
        }

        // Check leave
        if ($this->user->approvedLeaveDates($today)) {
            throwException('You are on leave today!');
        }

        // build schedule date times
        $scheduleStartDateTime = Carbon::parse("{$today} {$dutySchedule->start_time}");
        $scheduleEndDateTime = Carbon::parse("{$today} {$dutySchedule->end_time}");

        if (! $dutySchedule->end_on_same_date) {
            $scheduleEndDateTime->addDay(); // shift goes overnight
        }

        // check-in info
        $checkInInfo = [
            'schedule_start_time' => $scheduleStartDateTime->format('Y-m-d H:i:s'),
            'schedule_end_time' => $scheduleEndDateTime->format('Y-m-d H:i:s'),
            'checkin_consider_time' => $dutySchedule->checkin_consider_time,
            'checkout_consider_time' => $dutySchedule->checkout_consider_time,
            'auto_check_out_time' => $scheduleEndDateTime
                ->copy()
                ->addMinutes((int) $dutySchedule->max_over_time)
                ->format('Y-m-d H:i:s'),
            'ip_address' => @getUserIp(),
            'latitude' => $request->latitude ?? null,
            'longitude' => $request->longitude ?? null,
            'location' => $userAddress,
            'reason' => @$request->reason,
            'is_manual' => @$request->manual_attendance ?? false,
            'manual_checkin_by' => @$request->manual_attendance ? Auth::user()->name.' | '.Auth::user()->employee_id : null,
            ...$this->attestationInfo($request),
        ];

        $attendance = new Attendance;
        $attendance->user_id = $this->user->id;
        $attendance->date = $today;
        $attendance->check_in = $this->now->toDateTimeString();
        $attendance->checkin_status = $checkInStatus;
        $attendance->late_duration = $lateDuration;
        $attendance->check_in_info = $checkInInfo;
        $attendance->duty_schedule_id = $dutySchedule->id;
        $attendance->status = 'check_in';

        // Selfie image
        if (isEnabledSelfieBaseAttendance() && $request->selfie_image) {
            $checkInImage = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($request->selfie_image, 'attendance'),
            ];

            $attendance->check_in_image = json_encode($checkInImage);
        }

        $attendance->save();

        // Check tardy is applicable
        if (isModuleActive('Tardy') && $checkInStatus === 'late') {
            $this->tardyLog($attendance->id, 'check_in', $lateDuration, @$request->reason, $today);
        }

        $this->attendance = $attendance;

        return $attendance;
    }

    protected function autoCheckOut($request = null)
    {
        $attendance = Attendance::where('user_id', $this->user->id)
            ->where('check_in_info->auto_check_out_time', '<', $this->now->toDateTimeString())
            ->whereIn('status', ['check_in', 'break'])
            ->whereNull('check_out')
            ->latest('id')
            ->first();

        if ($attendance) {
            $logs = collect($attendance->attendance_log ?? []);
            $now = Carbon::parse($attendance->check_in_info['schedule_end_time']);

            $lastBreakIndex = $logs->keys()->last(fn ($key) => empty($logs[$key]['end_time']));

            // Add End Log for Break
            if (! is_null($lastBreakIndex)) {
                $start = Carbon::parse($logs[$lastBreakIndex]['start_time']);

                $break = $logs[$lastBreakIndex];
                $break['end_time'] = $now->format('Y-m-d H:i:s');
                $break['difference'] = $start->diffInMinutes($now);
                $break['reason'] = 'Auto closed';

                $logs->put($lastBreakIndex, $break);
            }

            $checkOutInfo = [
                'ip_address' => getUserIp(),
                /*
                 * `?? null`, because this path is also driven by the AUTO
                 * checkout job, which hands in a plain object carrying only
                 * user_id and is_auto_checkout - there is no device and no
                 * coordinates to report.
                 *
                 * Without the guard every scheduled auto-checkout died on
                 * "Undefined property: stdClass::$latitude" and the employee was
                 * simply never checked out. Every other property read in this
                 * file is already guarded; these two were not.
                 */
                'latitude' => $request->latitude ?? null,
                'longitude' => $request->longitude ?? null,
                'location' => ($request->is_auto_checkout ?? false)
                    ? 'N/A'
                    : getUserAddress($request->latitude ?? null, $request->longitude ?? null),
                'reason' => null,
                'is_manual' => false,
                'manual_checkout_by' => null,
                'is_auto_checkout' => true,
                // Generated by the scheduler, not by any device.
                'attestation_platform' => 'server',
                'mock_location_checked' => false,
            ];

            $attendance->check_out_info = $checkOutInfo;
            $attendance->attendance_log = $logs->toArray();
            $attendance->status = 'check_out';
            $attendance->stay_time = $this->calculateStayTime($attendance->check_in, $now);
            $attendance->check_out = $now;
            $attendance->checkout_status = 'auto_check_out';

            $attendance->update();

            $this->finalizeAttendance('check_out', $attendance, $now, $request);
        }
    }

    public function calculateStayTime($checkInTime, $checkOutTime)
    {
        $checkIn = Carbon::parse($checkInTime);
        $checkOut = Carbon::parse($checkOutTime);

        $diffInSeconds = $checkOut->timestamp - $checkIn->timestamp;

        return $diffInSeconds >= 0 ? gmdate('H:i:s', $diffInSeconds) : '00:00:00';
    }

    protected function finalizeAttendance($type, $model, $time = null, $request = null)
    {
        $logs = collect($model->attendance_log ?? []);
        $now = $time ?? $this->now;

        $breakLogs = $logs->values();
        $schedule_start = Carbon::parse($model->check_in_info['schedule_start_time']);
        $schedule_end = Carbon::parse($model->check_in_info['schedule_end_time']);

        $consider_buffer = (int) ($model->check_in_info['checkout_consider_time'] ?? 0);

        $completedBreaks = $breakLogs->whereNotNull('end_time')->filter(
            fn ($b) => Carbon::parse($b['end_time'])->lessThanOrEqualTo($schedule_end)
        );

        $break_time = $completedBreaks->sum('difference');

        $checkIn = $model->check_in ? Carbon::parse($model->check_in) : null;
        $checkOut = $model->check_out ? Carbon::parse($model->check_out) : ($type === 'check_out' ? $now : null);

        $nowOrOut = $checkOut ?? $now;

        $worked_time = $checkIn ? $checkIn->diffInMinutes($nowOrOut) - $break_time : 0;
        $stay_time = $checkIn ? $checkIn->diffInMinutes($nowOrOut) : 0;
        $late_duration = ($checkIn && $checkIn->gt($schedule_start)) ? $schedule_start->diffInMinutes($checkIn) : 0;

        $early_exit = 0;
        $over_time = 0;
        $checkout_status = null;

        if ($checkOut) {
            if ($time) {
                // For auto check out
                $checkout_status = 'auto_check_out';
            } else {
                if ($checkOut->lt($schedule_end)) {
                    $early_exit = $checkOut->diffInMinutes($schedule_end);
                    $checkout_status = 'left_early';
                } else {
                    $considered = $schedule_end->copy()->addMinutes($consider_buffer);
                    $checkout_status = $checkOut->lte($considered) ? 'left_timely' : 'left_later';

                    if ($checkOut->gt($schedule_end)) {
                        $over_time = $schedule_end->diffInMinutes($checkOut);
                    }
                }
            }
        }

        $data = [
            'attendance_log' => $breakLogs->toArray(),
            'status' => $model->status,
            'break_time' => $this->minToTimeString($break_time),
            'worked_time' => $this->minToTimeString($worked_time),
            'stay_time' => $this->minToTimeString($stay_time),
            'late_duration' => $this->minToTimeString($late_duration),
            'early_exit_duration' => $this->minToTimeString($early_exit),
            'over_time' => $this->minToTimeString($over_time),
        ];

        if ($type === 'check_out') {
            $data['check_out'] = $now->format('Y-m-d H:i:s');
            $data['checkout_status'] = $checkout_status;
        }

        $model->update($data);

        if (isModuleActive('Tardy')) {
            if (($type === 'check_in' || $type === 'check_out' || $type === 'back') && $request->is_auto_checkout != true) {
                $type = $type === 'back' ? 'break' : $type;

                $duration = null;
                if ($type === 'check_in') {
                    $duration = $model->late_duration;
                } elseif ($type === 'check_out') {
                    $duration = $model->early_exit_duration;
                } elseif ($type === 'break') {
                    $duration = $model->break_time;
                }

                if ($type === 'break' || $model->checkin_status === 'late' || $model->checkout_status === 'left_early') {
                    $this->tardyLog($model->id, $type, $duration, @$request->reason, $model->date);
                }

                if ($request->manual_attendance) {
                    $shouldDelete = match ($type) {
                        'check_in' => $model->checkin_status === 'on_time',
                        'check_out' => in_array($model->checkout_status, ['left_timely', 'left_later']),
                        default => false,
                    };

                    if ($shouldDelete) {
                        $model->tardyRecords()
                            ->whereHas('tardyRule', fn ($q) => $q->where('type', $type))
                            ->delete();
                    }
                }
            }
        }
    }

    public function minToTimeString($minutes)
    {
        if ($minutes <= 0) {
            return '00:00:00';
        }

        // Round to nearest whole minute
        $minutes = (int) round($minutes);

        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        // Format as HH:MM:SS
        return sprintf('%02d:%02d:%02d', $hours, $mins, 0);
    }

    public function tardyLog($attendanceId, $type, $duration, $reason = null, $date = null)
    {
        (new TardyRecordRepository)->store($attendanceId, $type, $duration, $reason, $date);
    }

    protected function handleBreak($model, $title = 'Break', $reason = '')
    {
        if (! $model) {
            return;
        }

        $logs = collect($model->attendance_log ?? []);
        $now = $this->now;

        $scheduleStartTime = Carbon::parse($model->check_in_info['schedule_start_time']);
        $autoCheckOutTime = Carbon::parse($model->check_in_info['auto_check_out_time']);

        if (! $now->between($scheduleStartTime, $autoCheckOutTime)) {
            throwException('Break is allowed between '.formatDateTime($scheduleStartTime).' to '.formatDateTime($autoCheckOutTime).' you are currently at '.formatDateTime($now));
        }

        // Get current break-in and break-out for overlap detection
        $breakIn = $now->format('H:i:s');
        $breakOut = $now->copy()->addMinutes(1)->format('H:i:s'); // temporary placeholder (1 min window)

        // Convert to proper Carbon for comparison
        $newStart = Carbon::createFromFormat('H:i:s', $breakIn);
        $newEnd = Carbon::createFromFormat('H:i:s', $breakOut);

        // 🧠 Check for overlap with existing logs
        foreach ($logs as $log) {
            if (! isset($log['start_time']) || ! isset($log['end_time'])) {
                continue;
            }

            $logStart = Carbon::parse($log['start_time']);
            $logEnd = Carbon::parse($log['end_time']);

            // swap if invalid (start > end)
            if ($logStart->gt($logEnd)) {
                [$logStart, $logEnd] = [$logEnd, $logStart];
            }

            // Check if new break overlaps existing one
            if ($newStart->lt($logEnd) && $newEnd->gt($logStart)) {
                $breakStart = $logStart->format('H:i:s');
                $breakEnd = $logEnd->format('H:i:s');
                throwException('A break already exists from '.formatTime($breakStart).' to '.formatTime($breakEnd));
            }
        }

        /*
         * 🚀 Add new break log
         *
         * `title` defaults to 'Break' in the signature, but every real caller
         * passes an explicit null - syncAttendance() forwards its own $title
         * parameter, which is null for an ordinary break - so the default never
         * applied and every break in production stored title=NULL, reason=NULL.
         * Coalesce here, where the row is actually written, so a break always
         * says what it is. `end_time` and `difference` stay null on purpose:
         * they are genuinely unknown until the break ends.
         */
        $logs->push([
            'start_time' => $now->format('Y-m-d H:i:s'),
            'end_time' => null,
            'difference' => null,
            'type' => 'break',
            'title' => $title ?: 'Break',
            'reason' => $reason ?: null,
        ]);

        $model->update([
            'attendance_log' => $logs->toArray(),
            'status' => 'break',
        ]);

        return $model;
    }

    protected function handleBack($model)
    {
        if (! $model || $model->status !== 'break') {
            return;
        }

        $logs = collect($model->attendance_log ?? []);
        $now = $this->now;

        $lastBreakIndex = $logs->keys()->last(fn ($key) => empty($logs[$key]['end_time']));
        // Add End Log for Break
        if (! is_null($lastBreakIndex)) {
            $start = Carbon::parse($logs[$lastBreakIndex]['start_time']);
            $break = $logs[$lastBreakIndex];
            $break['end_time'] = $now->format('Y-m-d H:i:s');
            $break['difference'] = $start->diffInMinutes($now);
            $logs->put($lastBreakIndex, $break);
        }

        $model->update([
            'attendance_log' => $logs->toArray(),
            'status' => 'check_in',
        ]);

        return $model;
    }

    public function scheduleExist($dutySchedule, $checkInTime)
    {
        $startTime = Carbon::parse($dutySchedule->start_time)
            ->subMinutes($dutySchedule->early_checkin_buffer)
            ->format('H:i:s');

        $endTime = Carbon::parse($dutySchedule->end_time)->format('H:i:s');

        // Check if shift spans over midnight
        if ($startTime > $endTime) {
            // Overnight shift: match if check-in is >= start OR <= end
            return $checkInTime >= $startTime || $checkInTime <= $endTime;
        } else {
            // Normal shift
            return $checkInTime >= $startTime && $checkInTime <= $endTime;
        }
    }

    public function isLocationAllowed($request)
    {
        $locations = LocationBind::active()
            ->where(function ($query) {
                $query->whereNull('user_id')->orWhere('user_id', $this->user->id);
            })->get();

        if ($locations->isEmpty()) {
            return true;
        }

        foreach ($locations ?? [] as $location) {
            $distance = $this->distanceCalculate($request->latitude, $request->longitude, $location->latitude, $location->longitude);

            if ($distance <= intval($location->distance)) {
                return true;
            }
        }

        return false;
    }

    public function distanceCalculate($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Earth's radius in meters

        // Convert degrees to radians
        $lat1Rad = deg2rad($lat1);
        $lon1Rad = deg2rad($lon1);
        $lat2Rad = deg2rad($lat2);
        $lon2Rad = deg2rad($lon2);

        // Haversine formula
        $latDiff = $lat2Rad - $lat1Rad;
        $lonDiff = $lon2Rad - $lon1Rad;

        $a = sin($latDiff / 2) ** 2 +
            cos($lat1Rad) * cos($lat2Rad) *
            sin($lonDiff / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        // Distance in meters
        return $earthRadius * $c;
    }

    public function isIpAllowed(): bool
    {
        $userId = $this->user->id;
        $ipAddress = getUserIp();

        $hasUserIpBind = UserIpBind::where('user_id', $userId)->exists();
        $hasGlobalIpSetup = IpSetup::active()->exists();

        // If no IP restriction setup exists at all → restricted
        if (! $hasUserIpBind && ! $hasGlobalIpSetup) {
            return true;
        }

        $userIpAllowed = UserIpBind::where('user_id', $userId)
            ->whereJsonContains('ip_addresses', $ipAddress)
            ->exists();

        $globalIpAllowed = IpSetup::active()
            ->where('ip_address', $ipAddress)
            ->exists();

        // Restricted if IP is NOT allowed in either place
        return $userIpAllowed || $globalIpAllowed;
    }

    public function isWeekend(array $weekends)
    {
        $currentDay = $this->now->format('l');

        return in_array(lcfirst($currentDay), $weekends);
    }

    protected function handleCheckOut($attendance, $request = null)
    {
        if (! $attendance) {
            throwException('Attendance not found!');
        }

        $authUser = $this->user->load('attendanceConfig');
        $attendanceConfig = $authUser->attendanceConfig;

        if (! $request->is_auto_checkout) {
            // Check location
            if (isModuleActive('AreaBasedAttendance') && ! $attendanceConfig->is_free_location && ! $this->isLocationAllowed($request)) {
                throwException('Your location is not valid!');
            }

            // Check IP
            if (isModuleActive('IpBasedAttendance') && ! $attendanceConfig->is_free_ip && ! $this->isIpAllowed()) {
                throwException('Your ip address is not valid!');
            }
        }

        $checkOutInfo = [
            'ip_address' => getUserIp(),
            'latitude' => @$request->latitude,
            'longitude' => @$request->longitude,
            'location' => getUserAddress(@$request->latitude, @$request->longitude),
            'reason' => @$request->reason,
            'is_manual' => @$request->manual_attendance ?? false,
            'manual_checkout_by' => @$request->manual_attendance ? Auth::user()->name.' | '.Auth::user()->employee_id : null,
            'is_auto_checkout' => @$request->is_auto_checkout ?? false,
            ...$this->attestationInfo($request),
        ];

        $checkOutTime = $this->now->toDateTimeString();

        $attendance->check_out = $checkOutTime;
        $attendance->stay_time = $this->calculateStayTime($attendance->check_in, $checkOutTime);
        $attendance->check_out_info = $checkOutInfo;
        $attendance->status = 'check_out';

        // Selfie image
        if (isEnabledSelfieBaseAttendance() && $request->selfie_image) {
            $checkOutImage = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($request->selfie_image, 'attendance'),
            ];

            $attendance->check_out_image = json_encode($checkOutImage);
        }

        // Log
        $logs = collect($attendance->attendance_log ?? []);
        $now = $this->now;

        $lastBreakIndex = $logs->keys()->last(fn ($key) => empty($logs[$key]['end_time']));
        // Add End Log for Break
        if (! is_null($lastBreakIndex)) {
            $start = Carbon::parse($logs[$lastBreakIndex]['start_time']);
            $break = $logs[$lastBreakIndex];
            $break['end_time'] = $now->format('Y-m-d H:i:s');
            $break['difference'] = $start->diffInMinutes($now);
            $logs->put($lastBreakIndex, $break);
        }

        $attendance->attendance_log = $logs->toArray();
        $attendance->update();

        return $attendance;
    }

    public function checkInStatus($dutySchedule, $dutyDate): array
    {
        $checkIn = $this->now;
        $scheduleTime = $dutySchedule->start_time;
        $considerTime = $dutySchedule->checkin_consider_time;
        $startTime = Carbon::parse($dutyDate.' '.$scheduleTime);

        // Add consider time to start time (convert minutes to seconds)
        $considerTimeInSeconds = (int) $considerTime * 60;
        $startTimeWithConsider = $startTime->copy()->addSeconds($considerTimeInSeconds);

        $diffInSeconds = $startTime->diffInSeconds($checkIn, false);
        $time = gmdate('H:i:s', abs($diffInSeconds));

        if ($checkIn->lt($startTime)) {
            // Check in before start time
            $response = ['checkin_status' => 'on_time', 'late_duration' => '00:00:00'];
        } elseif ($checkIn->lte($startTimeWithConsider)) {
            // Check in within start time + consider time
            $response = ['checkin_status' => 'on_time', 'late_duration' => '00:00:00'];
        } else {
            // Check in after start time + consider time
            $response = ['checkin_status' => 'late', 'late_duration' => $time];
        }

        return $response;
    }

    public function getFormateDateTime($time, $format = 'Y-m-d H:i:s')
    {
        return Carbon::createFromFormat(
            $format,
            $this->now->format('Y-m-d').' '.$time,
            config('app.timezone')
        );
    }

    protected function verifyQrCode($request)
    {
        $attendanceMethods = $this->user->attendanceConfig->attendance_method ?? [];

        if (! in_array('qr_based_attendance', $attendanceMethods, true)) {
            throwException(_trans('common.QR based attendance is not enabled for you.'));
        }

        try {
            $qrData = decrypt($request->qr_value);
        } catch (DecryptException $e) {
            throwException(_trans('common.Invalid or corrupted QR code.'));
        }

        $id = $qrData['id'];
        $host = $qrData['host'];

        $qrCode = QrCode::with(['departments'])->active()->where('id', $id)->first();

        if (! $qrCode || $host != $request->getSchemeAndHttpHost()) {
            throwException(_trans('common.Invalid QR code'));
        }

        if ($qrCode->departments->isNotEmpty()) {
            $userDepartmentId = $this->user->department_id;

            if (! $qrCode->departments->pluck('id')->contains($userDepartmentId)) {
                throwException(_trans('common.You are not allowed to access this QR code.'));
            }
        }

        if ($qrCode->latitude && $qrCode->longitude && $qrCode->distance) {
            $distance = $this->distanceCalculate($request->latitude, $request->longitude, $qrCode->latitude, $qrCode->longitude);

            if (intval($distance) > intval($qrCode->distance)) {
                throwException(_trans('common.This location is not allowed to access this QR code.'));
            }
        }

        return true;
    }

    /**
     * Bound a client-supplied punch time, falling back to the server clock.
     *
     * `utc_date` + `utc_time` come from the employee's own device and used to
     * be written to the attendance row verbatim, with no sanity check. They
     * are only legitimate for a punch the server could not witness at the
     * time - one queued while the device was offline. For an online punch the
     * server is present and its own clock is the only value a client cannot
     * influence.
     *
     * Unbounded, this is a forgery primitive: change the device clock, clock
     * in whenever you like. On web it needs no tampering at all - NTP is
     * impossible in a browser (no UDP) and the Android uptime MethodChannel
     * does not exist, so TrustedTimeService silently degrades to the wall
     * clock and the app posts it in good faith.
     *
     * The bounds are deliberately ASYMMETRIC and must stay that way: a punch
     * that has already happened can be old, because it sat in the offline
     * queue, but it can never be in the future beyond ordinary clock skew.
     *
     * There is deliberately NO exemption for `manual_attendance`. It is not in
     * CheckinRequest::rules(), so any client can set it, and an exemption
     * would make this whole check a one-field bypass. Genuine admin
     * back-dating arrives on the `date`/`time` branch instead, which this does
     * not touch.
     */
    protected function resolveClientTimestamp(string $claimed, $userId = null): Carbon
    {
        $serverNow = now();

        try {
            $clientNow = Carbon::createFromFormat('Y-m-d H:i:s', $claimed);
        } catch (\Throwable $e) {
            $clientNow = false;
        }

        /*
         * date_format validation should have rejected this already, but
         * syncAttendance() is also reachable from paths that run no
         * FormRequest at all (jobs, commands, module code), so do not assume.
         */
        if (! $clientNow instanceof Carbon) {
            Log::warning('Attendance: unparseable client timestamp, using server clock', [
                'user_id' => $userId,
                'claimed' => $claimed,
            ]);

            return $serverNow;
        }

        $futureLimit = (int) config('attendance.max_client_future_minutes', 5);
        $backdateLimit = (int) config('attendance.max_client_backdate_minutes', 1440);

        // Signed, and positive when the client claims a time in the future.
        $driftMinutes = $serverNow->diffInMinutes($clientNow, false);

        if ($driftMinutes > $futureLimit || $driftMinutes < -$backdateLimit) {
            /*
             * Logged at warning rather than swallowed: a spike here is either
             * a real forgery attempt or a client whose clock handling broke,
             * and both are things someone needs to see.
             */
            Log::warning('Attendance: client timestamp out of bounds, using server clock', [
                'user_id' => $userId,
                'claimed_utc' => $clientNow->toDateTimeString(),
                'server_utc' => $serverNow->toDateTimeString(),
                'drift_minutes' => $driftMinutes,
                'future_limit_minutes' => $futureLimit,
                'backdate_limit_minutes' => $backdateLimit,
            ]);

            return $serverNow;
        }

        return $clientNow;
    }

    /**
     * What kind of client produced this punch, and whether it could vouch for
     * its own location.
     *
     * A browser punch and a hardened Android punch are otherwise
     * indistinguishable in the audit record. On Android the app checks for
     * mock-location providers and known fake-GPS packages before punching; in
     * a browser neither check exists, and the platform-neutral heuristics that
     * remain cannot substitute for them. An auditor reading a row needs to
     * know which of the two they are looking at.
     *
     * This is the client's own claim, not proof - a modified client can lie
     * about it. It is still worth recording: an honest majority is what makes
     * an outlier visible. The platform is whitelisted rather than stored raw,
     * so a client cannot write arbitrary text into the audit JSON.
     */
    protected function attestationInfo($request): array
    {
        $platform = (string) (@$request->attestation_platform ?? '');

        return [
            'attestation_platform' => in_array($platform, ['android', 'ios', 'browser', 'server'], true)
                ? $platform
                : 'unknown',
            'mock_location_checked' => filter_var(
                @$request->mock_location_checked ?? false,
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }
}
