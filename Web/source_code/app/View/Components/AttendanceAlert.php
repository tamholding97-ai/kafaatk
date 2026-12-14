<?php

namespace App\View\Components;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

class AttendanceAlert extends Component
{
    public $type;

    public $text;

    public $textColor = 'text-danger';

    public $isReasonRequired = false;

    public function __construct($type = 'checkin')
    {
        $this->type = $type;
    }

    public function render(): View|Closure|string
    {
        $this->prepare();

        return view('components.attendance-alert');
    }

    protected function prepare()
    {
        $type = $this->type;

        if (in_array($type, ['checkin', 'checkout'])) {
            $data = $this->getInOutStatus($type);

            $color = match ($data['status']) {
                'late' => 'text-danger',
                'leave_early' => 'text-disabled',
                'on_time', 'timely' => 'text-success',
                default => 'text-dark',
            };

            $status = ucfirst(str_replace('_', ' ', strtolower($data['status'])));

            $this->text = $data['status'] == 'leave_early' ? $data['time'].' remaining to schedule end' : "$status ".$data['time'];
            $this->textColor = $color;
            $this->isReasonRequired = $this->isReasonRequired($type);
        } elseif ($type === 'break_start') {
            $this->text = 'Break Start '.formatTime(now()->format('H:i:s'));
        } elseif ($type === 'leave_apply') {
            $leaveSummary = Auth::user()->leaveSummary();

            $totalLeave = $leaveSummary->sum('assigns_days');
            $remainingLeave = $leaveSummary->sum('remaining_days');

            $this->text = "Total : {$totalLeave} | Available : {$remainingLeave}";
        }
    }

    private function getInOutStatus($type)
    {
        $dutySchedule = Auth::user()?->attendance;

        if (! $dutySchedule) {
            return ['status' => 'Not checkin', 'time' => null];
        }

        $now = Carbon::now();
        $startTime = Carbon::parse($dutySchedule->check_in_info['schedule_start_time']);
        $endTime = Carbon::parse($dutySchedule->check_in_info['schedule_end_time']);

        if ($type === 'checkin') {
            if ($now->lt($startTime)) {
                $diff = $startTime->diff($now);

                return [
                    'status' => 'Early',
                    'time' => $diff->format('%h h %i m'),
                ];
            } elseif ($now->gt($startTime)) {
                $diff = $now->diff($startTime);

                return [
                    'status' => 'Late',
                    'time' => $diff->format('%h h %i m'),
                ];
            } else {
                return [
                    'status' => 'on_time',
                    'time' => '0 h 0 m',
                ];
            }
        } elseif ($type === 'checkout') {
            if ($now->lt($endTime)) {
                $diff = $endTime->diff($now);

                return [
                    'status' => 'leave_early',
                    'time' => $diff->format('%h h %i m'),
                ];
            } elseif ($now->gt($endTime)) {
                $diff = $now->diff($endTime);

                return [
                    'status' => 'overtime',
                    'time' => $diff->format('%h h %i m'),
                ];
            } else {
                return [
                    'status' => 'timely',
                    'time' => '0 h 0 m',
                ];
            }
        }
    }

    private function isReasonRequired($type = 'checkin')
    {
        $user = Auth::user();
        $dutySchedule = $user->dutySchedules()?->first();
        $isReasonRequired = @$user->department->is_reason_required;

        if (! $dutySchedule || ! $isReasonRequired) {
            return false;
        }

        $now = Carbon::now();

        if ($type === 'checkin') {
            $checkinLimit = Carbon::parse($dutySchedule->start_time)->addMinutes((int) $dutySchedule->checkin_consider_time);

            return $now->gt($checkinLimit);
        } elseif ($type === 'checkout') {
            $checkoutLimit = Carbon::parse($dutySchedule->end_time)->subMinutes((int) $dutySchedule->checkout_consider_time);

            return $now->lt($checkoutLimit);
        }

        return false;
    }
}
