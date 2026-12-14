<?php

namespace Modules\ApiVersion1\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CheckinRequest extends FormRequest
{
    public function rules(): array
    {
        $user = Auth::user();
        $dutySchedule = $user->dutySchedules->first();
        $isReasonRequired = @$user->department->is_reason_required;

        $reasonRequired = false;

        if ($dutySchedule && $isReasonRequired) {
            $checkInConsiderTime = (int) $dutySchedule->checkin_consider_time;
            /*
             * An online punch now sends no timestamp at all, so parsing the
             * concatenation would hand Carbon a bare ' ' and yield whatever it
             * makes of that. Fall back to the server clock explicitly, which
             * is the time this punch is about to be recorded at anyway.
             */
            $now = $this->filled('utc_date') && $this->filled('utc_time')
                ? Carbon::parse($this->utc_date.' '.$this->utc_time)
                : now();

            $allowedCheckinTime = Carbon::parse($dutySchedule->start_time)->addMinutes($checkInConsiderTime);

            if ($now->greaterThan($allowedCheckinTime)) {
                $reasonRequired = true;
            }
        }

        /*
         * A selfie, when this employee's attendance method requires one AND the
         * operator has switched enforcement on.
         *
         * `selfie_image` was previously not in this list at all - not even as a
         * nullable rule - so the server accepted any check-in without one and
         * LogAttendance stored the image only `if ($request->selfie_image)`.
         * A selfie requirement that is satisfied by omitting the field proves
         * nothing about who clocked in.
         *
         * Gated on PlatformSetting::requiresSelfie(), off by default, because
         * every app build currently installed sends no selfie: enforcing before
         * those devices are updated would stop real employees clocking in
         * altogether. See the constant's docblock for the intended sequence.
         */
        return [
            'latitude' => 'required',
            'longitude' => 'required',
            'utc_date' => ['nullable', 'date_format:Y-m-d'],
            'utc_time' => ['nullable', 'date_format:H:i:s'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i:s'],
            'reason' => $reasonRequired ? 'required' : 'nullable',
            'selfie_image' => \App\Support\SelfieAttendance::rules(),
        ];
    }

    public function messages(): array
    {
        return \App\Support\SelfieAttendance::messages('check in');
    }

    public function authorize(): bool
    {
        return true;
    }
}
