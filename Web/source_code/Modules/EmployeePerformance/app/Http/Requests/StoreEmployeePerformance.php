<?php

namespace Modules\EmployeePerformance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\EmployeePerformance\Enums\EmploymentStatusEnum;
use Modules\EmployeePerformance\Enums\LeaveStatusEnum;
use Modules\EmployeePerformance\Enums\OverallPerformanceEnum;

use function implode;

class StoreEmployeePerformance extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'user_id' => 'required',
            'team_leader_or_rep' => 'required|max:255',
            'shift' => 'required|max:255',
            'employment_status' => 'required|in:'.implode(',', EmploymentStatusEnum::toArray()),
            'overall_performance' => 'required|in:'.implode(',', OverallPerformanceEnum::toArray()),
            'leave_status' => 'required|in:'.implode(',', LeaveStatusEnum::toArray()),
            'leaves_on_monday_or_friday' => 'required',
            'verbal_warning_count' => 'required',
            'write_up_count' => 'required',
            'tl_ranking' => 'required|in:'.implode(',', OverallPerformanceEnum::toArray()),
            'hr_ranking' => 'required|in:'.implode(',', OverallPerformanceEnum::toArray()),
            'tl_review' => 'required',
            'hr_review' => 'required',
            'date' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'The user type is required.',
            'team_leader_or_rep.required' => 'The team leader is required.',
            'team_leader_or_rep.max' => _trans('common.Team leader name may not be greater than 255 characters'),
            'shift.required' => 'The shift is required.',
            'shift.max' => _trans('common.Shift name may not be greater than 255 characters'),
            'employment_status.required' => 'The employment status is required.',
            'employment_status.in' => 'The selected employment status is invalid.',
            'overall_performance.required' => 'The overall performance is required.',
            'overall_performance.in' => 'The selected overall performance is invalid.',
            'leave_status.required' => 'The leave status is required.',
            'leave_status.in' => 'The selected leave status is invalid.',
            'leaves_on_monday_or_friday.required' => 'The leaves on monday or friday is required.',
            'verbal_warning_count.required' => 'The verbal warning count is required.',
            'write_up_count.required' => 'The write up count is required.',
            'tl_ranking.required' => 'The tl ranking is required.',
            'tl_ranking.in' => 'The selected tl ranking is invalid.',
            'hr_ranking.required' => 'The hr ranking is required.',
            'hr_ranking.in' => 'The selected hr ranking is invalid.',
            'tl_review.required' => 'The tl review is required.',
            'hr_review.required' => 'The hr review is required.',
            'date.required' => 'The date is required.',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
