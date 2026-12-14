<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Attendance\Attendance;
use App\Models\Attendance\DutySchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Model::unguard();

        $this->command->info('Creating attendance records...');

        // Get all users with their duty schedules
        $users = User::with(['dutySchedules', 'attendanceConfig'])->isActive()->companyBranchFilter()->get();
        $dutySchedules = DutySchedule::all();

        if ($users->isEmpty() || $dutySchedules->isEmpty()) {
            $this->command->warn('No users or duty schedules found. Please run UserSeeder and DutyScheduleSeeder first.');

            return;
        }

        // Ensure we have at least 6 users (5 absent + 1 present minimum)
        if ($users->count() < 6) {
            $this->command->warn('Need at least 6 users to create attendance with 5 absent per day. Found: '.$users->count());

            return;
        }

        // Generate attendance for current month and next month
        $startDate = Carbon::now()->subMonth(2)->startOfMonth(); // Start of previous month
        $endDate = Carbon::yesterday(); // End of next month

        $attendanceRecords = [];

        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            // Skip weekends (Saturday and Sunday by default) - check with first user's config
            if (! $this->isWeekend($currentDate, $users->first())) {
                // Select 5 random users to be absent today
                $absentUsers = $users->random(5);
                $presentUsers = $users->whereNotIn('id', $absentUsers->pluck('id'));

                $this->command->info("Date: {$currentDate->format('Y-m-d')} - Absent users: ".$absentUsers->pluck('name')->implode(', '));

                // Generate attendance for present users only
                foreach ($presentUsers as $user) {
                    // Get user's duty schedule (default to first one if none assigned)
                    $userDutySchedule = $user->dutySchedules->first() ?? $dutySchedules->first();

                    // Generate exactly one complete attendance record per day per user
                    $attendanceRecord = $this->generateCompleteAttendanceRecord($user, $currentDate, $userDutySchedule);
                    if ($attendanceRecord) {
                        $attendanceRecords[] = $attendanceRecord;
                    }
                }
            }

            $currentDate->addDay();
        }

        // Insert all records in chunks for better performance
        if (! empty($attendanceRecords)) {
            $chunks = array_chunk($attendanceRecords, 100);
            foreach ($chunks as $chunk) {
                Attendance::insert($chunk);
            }

            $this->command->info('Created '.count($attendanceRecords).' complete attendance records.');
        }

        Model::reguard();
    }

    /**
     * Check if the given date is a weekend for the user
     */
    private function isWeekend(Carbon $date, User $user): bool
    {
        $weekends = $user->attendanceConfig->weekends ?? ['Saturday', 'Sunday'];

        return in_array($date->format('l'), $weekends);
    }

    /**
     * Generate a complete attendance record with both check_in and check_out
     */
    private function generateCompleteAttendanceRecord(User $user, Carbon $date, DutySchedule $dutySchedule): array
    {
        // 20% chance of being late
        $isLate = rand(1, 100) <= 20;

        // 15% chance of leaving early
        $isEarlyExit = rand(1, 100) <= 15;

        return $this->generatePresentRecord($user, $date, $dutySchedule, $isLate, $isEarlyExit);
    }

    /**
     * Generate a present attendance record with complete check_in and check_out
     */
    private function generatePresentRecord(User $user, Carbon $date, DutySchedule $dutySchedule, bool $isLate, bool $isEarlyExit): array
    {
        // Create schedule times for the specific date
        $scheduleStart = $date->copy()->setTimeFromTimeString($dutySchedule->start_time);
        $scheduleEnd = $date->copy()->setTimeFromTimeString($dutySchedule->end_time);

        // Handle night shifts that end the next day
        if ($dutySchedule->end_on_same_date == 0) {
            $scheduleEnd->addDay();
        }

        // Generate check-in time
        $checkInTime = $this->generateCheckInTime($date, $scheduleStart, $isLate);

        // Generate check-out time
        $checkOutTime = $this->generateCheckOutTime($date, $scheduleEnd, $isEarlyExit);

        // Generate random break-only log entries
        $attendanceLog = $this->generateAttendanceLogEntries($checkInTime, $checkOutTime);

        // Calculate total durations
        $totalStayTimeSeconds = $checkInTime->diffInSeconds($checkOutTime);
        $totalBreakTimeSeconds = 0;
        foreach ($attendanceLog as $entry) {
            if ($entry['type'] === 'break') {
                $totalBreakTimeSeconds += $entry['difference'] * 60;
            }
        }
        $workedTime = max(0, $totalStayTimeSeconds - $totalBreakTimeSeconds);

        // Late
        $lateDuration = null;
        $lateReason = null;
        if ($isLate && $checkInTime->gt($scheduleStart)) {
            $lateDuration = $checkInTime->diffInSeconds($scheduleStart);
        }

        // Early Exit
        $earlyExitDuration = null;
        if ($isEarlyExit && $checkOutTime->lt($scheduleEnd)) {
            $earlyExitDuration = $scheduleEnd->diffInSeconds($checkOutTime);
        }

        // Overtime
        $overTime = 0;
        if (! $isEarlyExit && $checkOutTime->gt($scheduleEnd)) {
            $overTime = $scheduleEnd->diffInSeconds($checkOutTime);
        }

        // Common check info data
        $baseCheckInfo = [
            'ip_address' => $this->generateRandomIP(),
            'location' => $this->generateRandomLocation(),
            'device' => $this->generateRandomDevice(),
            'method' => 'normal_attendance',
            'city' => null,
            'country' => null,
            'country_code' => null,
            'latitude' => $this->generateRandomLatitude(),
            'longitude' => $this->generateRandomLongitude(),
            'schedule_start_time' => $scheduleStart->format('H:i:s'),
            'schedule_end_time' => $scheduleEnd->format('H:i:s'),
            'schedule_consider_time' => (string) $dutySchedule->consider_time,
            'auto_check_out_time' => $scheduleEnd->copy()->addHour()->format('Y-m-d H:i:s'),
        ];

        return [
            'user_id' => $user->id,
            'date' => $date->format('Y-m-d'),
            'check_in' => $checkInTime->format('Y-m-d H:i:s'),
            'check_out' => $checkOutTime->format('Y-m-d H:i:s'),
            'stay_time' => $this->secondsToTime($totalStayTimeSeconds),
            'worked_time' => $this->secondsToTime($workedTime),
            'break_time' => $this->secondsToTime($totalBreakTimeSeconds),
            'over_time' => $this->secondsToTime($overTime),
            'late_duration' => $lateDuration ? $this->secondsToTime($lateDuration) : null,
            'early_exit_duration' => $earlyExitDuration ? $this->secondsToTime($earlyExitDuration) : null,
            'checkin_status' => $isLate ? AttendanceStatus::LATE : AttendanceStatus::ON_TIME,
            'checkout_status' => $isEarlyExit ? AttendanceStatus::LEFT_EARLY : ($overTime > 0 ? AttendanceStatus::LEFT_LATER : AttendanceStatus::LEFT_TIMELY),
            'check_in_info' => json_encode($baseCheckInfo),
            'check_out_info' => json_encode($baseCheckInfo),
            'attendance_log' => json_encode($attendanceLog),
            'duty_schedule_id' => $dutySchedule->id,
            'status' => 'check_out',
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
            'created_at' => $checkInTime->format('Y-m-d H:i:s'),
            'updated_at' => $checkOutTime->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Generate check-in time
     */
    private function generateCheckInTime(Carbon $date, Carbon $scheduleStart, bool $isLate): Carbon
    {
        $checkInTime = $scheduleStart->copy();

        if ($isLate) {
            // Late by 5-60 minutes
            $lateMinutes = rand(5, 60);
            $checkInTime->addMinutes($lateMinutes);
        } else {
            // Early by 0-15 minutes or exactly on time
            $earlyMinutes = rand(-15, 0);
            $checkInTime->addMinutes($earlyMinutes);
        }

        return $checkInTime;
    }

    /**
     * Generate check-out time
     */
    private function generateCheckOutTime(Carbon $date, Carbon $scheduleEnd, bool $isEarlyExit): Carbon
    {
        $checkOutTime = $scheduleEnd->copy();

        if ($isEarlyExit) {
            // Leave 15-120 minutes early
            $earlyMinutes = rand(15, 120);
            $checkOutTime->subMinutes($earlyMinutes);
        } else {
            // Stay 0-60 minutes late or leave exactly on time
            $lateMinutes = rand(0, 60);
            $checkOutTime->addMinutes($lateMinutes);
        }

        return $checkOutTime;
    }

    private function generateAttendanceLogEntries(Carbon $checkInTime, Carbon $checkOutTime): array
    {
        $attendanceLog = [];

        // Determine number of breaks: randomly 2 or 3
        $numberOfBreaks = rand(2, 3);

        // Total available duration in minutes
        $totalDuration = $checkInTime->diffInMinutes($checkOutTime);

        if ($totalDuration <= 60) {
            return []; // Not enough time for meaningful breaks
        }

        // Generate break durations
        $breakDurations = [];
        for ($i = 0; $i < $numberOfBreaks; $i++) {
            // Randomly choose 30 mins or 10–15 mins
            $duration = rand(0, 1) ? 30 : rand(10, 15);
            $breakDurations[] = $duration;
        }

        // Track used break slots to avoid overlap
        $usedSlots = [];

        foreach ($breakDurations as $duration) {
            $maxStartMinute = $totalDuration - $duration;
            $tries = 0;
            $startMinute = null;

            // Try to find a non-overlapping start minute
            while ($tries < 20) {
                $randomMinute = rand(0, $maxStartMinute);

                // Check for overlap with existing slots
                $overlap = false;
                foreach ($usedSlots as [$usedStart, $usedEnd]) {
                    if (
                        ($randomMinute >= $usedStart && $randomMinute < $usedEnd) ||
                        ($randomMinute + $duration > $usedStart && $randomMinute + $duration <= $usedEnd)
                    ) {
                        $overlap = true;
                        break;
                    }
                }

                if (! $overlap) {
                    $startMinute = $randomMinute;
                    break;
                }

                $tries++;
            }

            if ($startMinute === null) {
                continue; // Couldn't find non-overlapping time
            }

            $breakStart = $checkInTime->copy()->addMinutes($startMinute);
            $breakEnd = $breakStart->copy()->addMinutes($duration);
            $difference = $duration;

            $attendanceLog[] = [
                'type' => 'break',
                'title' => 'Break',
                'reason' => '',
                'start_time' => $breakStart->format('H:i:s'),
                'end_time' => $breakEnd->format('H:i:s'),
                'difference' => $difference,
            ];

            $usedSlots[] = [$startMinute, $startMinute + $duration];
        }

        // Sort breaks by start_time
        usort($attendanceLog, function ($a, $b) {
            return strcmp($a['start_time'], $b['start_time']);
        });

        return $attendanceLog;
    }

    private function generateRandomIP(): string
    {
        return rand(192, 203).'.'.rand(168, 255).'.'.rand(1, 255).'.'.rand(1, 254);
    }

    private function generateRandomLocation()
    {
        $locations = ['Dhaka, Bangladesh', 'Gulshan, Dhaka', 'Dhanmondi, Dhaka', 'Uttara, Dhaka', 'Motijheel, Dhaka'];

        return $locations[array_rand($locations)];
    }

    private function generateRandomDevice(): array
    {
        $devices = [
            ['type' => 'mobile', 'name' => 'iPhone 13', 'os' => 'iOS 15.6'],
            ['type' => 'mobile', 'name' => 'Samsung Galaxy S22', 'os' => 'Android 12'],
            ['type' => 'desktop', 'name' => 'Windows PC', 'os' => 'Windows 11'],
            ['type' => 'desktop', 'name' => 'MacBook Pro', 'os' => 'macOS Monterey'],
            ['type' => 'mobile', 'name' => 'Google Pixel 6', 'os' => 'Android 13'],
            ['type' => 'tablet', 'name' => 'iPad Air', 'os' => 'iPadOS 15.6'],
        ];

        return $devices[array_rand($devices)];
    }

    private function generateRandomLatitude(): string
    {
        return number_format(rand(25000000, 55000000) / 1000000, 6); // Example: 25.000000 - 55.000000
    }

    private function generateRandomLongitude(): string
    {
        return number_format(rand(-12000000, 12000000) / 1000000, 6); // Example: -12.000000 to +12.000000
    }

    /**
     * Convert seconds to HH:MM:SS format
     */
    private function secondsToTime(int $seconds): string
    {
        // Ensure we don't have negative values
        $seconds = abs($seconds);

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }
}
