<?php

namespace App\Http\Requests\Leave;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class LeaveApplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('substitute_id') && $this->input('substitute_id') === '') {
            $this->merge(['substitute_id' => null]);
        }

        if ($this->filled('leave_from') && $this->filled('leave_to')) {

            $days = $this->dateDiff($this->input('leave_from'), $this->input('leave_to'));
            $this->merge(['days' => $days]);
        }
    }

    private function dateDiff(string $from, string $to): int
    {
        return Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
    }

    public function rules(): array
    {
        if ($this->input('_method') == 'PUT') {
            return [
                'status' => 'required',
                'response' => 'nullable|string|max:20000',
                'substitute_id' => 'nullable|exists:users,id',
                'leave_from' => 'nullable|date|before_or_equal:leave_to',
                'leave_to' => 'nullable|date|after_or_equal:leave_from',
                'referred_to' => 'required_if:status,referred|nullable|exists:users,id',
                'attachment_file' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png|max:2048',
            ];
        } else {
            return [
                'leave_assign_id' => 'required|exists:leave_assigns,id',
                'leave_from' => 'required|date|before_or_equal:leave_to',
                'leave_to' => 'required|date|after_or_equal:leave_from',
                'substitute_id' => 'nullable|exists:users,id',
                'reason' => 'required|string|max:20000',
                'attachment_file' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png|max:2048',
            ];
        }
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->input('_method') == 'PUT') {
                $leaveRequest = $this->route('leaveRequest');
                $leaveAssignId = $leaveRequest->leave_assign_id;
                $userId = $leaveRequest->user_id;
            } else {
                $leaveAssignId = $this->leave_assign_id;
                $userId = $this->user()->id;
            }

            if ($this->has('leave_from') && $this->has('leave_to') && $this->status != 'rejected') {
                $user = User::find($userId);
                $userSummary = $user->leaveSummary();

                $assignedLeave = $userSummary->where('leave_assign_id', $leaveAssignId)->first();

                if (! $assignedLeave) {
                    $validator->errors()->add('leave_to', 'Your department has been updated. Kindly reapply for your leave request.');

                    return;
                }

                if ($assignedLeave['remaining_days'] < $this->days) {
                    $validator->errors()->add('leave_to', "You only have {$assignedLeave['remaining_days']} leave day(s) remaining. You cannot apply for {$this->days} leave day(s).");

                    return;
                }

                $dateRange = collect();
                $currentDate = Carbon::parse($this->leave_from);
                $endDate = Carbon::parse($this->leave_to);

                while ($currentDate->lte($endDate)) {
                    $dateRange->push($currentDate->format('Y-m-d'));
                    $currentDate->addDay();
                }

                $existingDates = collect($user->approvedLeaveDates())->pluck('date');

                $commonDates = $dateRange->intersect($existingDates)->map(fn ($date) => formatDate($date));

                if ($commonDates->isNotEmpty()) {
                    $validator->errors()->add('leave_to', "You have already approved leave on {$commonDates->implode(', ')}.");

                    return;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'leave_from.before_or_equal' => 'Leave from date must be before or equal to leave to date.',
            'leave_to.after_or_equal' => 'Leave to date must be after or equal to leave from date.',
            'days.required' => 'Days field is required.',
            'leave_to.required' => 'Leave to date is required. If you are applying for full day leave, please leave to date same as leave from date.',
        ];
    }
}
