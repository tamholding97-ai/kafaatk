<?php

namespace Modules\ApiVersion1\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        $user = Auth::user();
        $dutySchedule = $user->dutySchedules->first();
        $isReasonRequired = @$user->department->is_reason_required;

        $reasonRequired = false;

        if ($dutySchedule && $isReasonRequired) {
            $checkoutConsiderTime = (int) $dutySchedule->checkout_consider_time;
            /*
             * An online punch now sends no timestamp at all, so parsing the
             * concatenation would hand Carbon a bare ' ' and yield whatever it
             * makes of that. Fall back to the server clock explicitly, which
             * is the time this punch is about to be recorded at anyway.
             */
            $now = $this->filled('utc_date') && $this->filled('utc_time')
                ? Carbon::parse($this->utc_date.' '.$this->utc_time)
                : now();

            // Allowed earliest checkout time = end_time - consider_time
            $allowedCheckoutTime = Carbon::parse($dutySchedule->end_time)->subMinutes($checkoutConsiderTime);

            // If user checks out BEFORE the allowed earliest time → reason required
            if ($now->lessThan($allowedCheckoutTime)) {
                $reasonRequired = true;
            }
        }

        // Check-OUT mirrors check-in: the app already captures a selfie on both,
        // and LogAttendance stores one on both (LogAttendance.php:315 and :759).
        // Enforcing only on check-in would leave half the record unproven.
        return [
            'latitude' => 'required',
            'longitude' => 'required',
            /*
             * Nullable, matching CheckinRequest.
             *
             * These were `required_without` pairs, which made it impossible to
             * omit all four - yet omitting them is exactly what an online
             * client should now do, so that LogAttendance falls through to the
             * server clock instead of trusting a device-supplied time. A
             * client timestamp is only sent for a punch queued while offline.
             */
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
        return \App\Support\SelfieAttendance::messages('check out');
    }

    public function authorize(): bool
    {
        return true;
    }
}
