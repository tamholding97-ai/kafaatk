<?php

namespace App\Support;

use App\Models\Central\PlatformSetting;

/**
 * The one definition of "is a photo required for this check-in".
 *
 * FOUR entry points reach the same attendance write: the mobile API's check-in
 * and check-out, and the web's. The rule started life on the API pair only, and
 * the result was a bypass that looked like a working feature: the web modal
 * captured a selfie, but nothing on the server required it, so
 *
 *     if (selfieFile) formData.append('selfie_image', selfieFile);
 *
 * in attendance.js meant a denied camera, a failed capture, or a hand-crafted
 * POST simply submitted without a photo and was accepted. A selfie requirement
 * that can be skipped by omitting the field proves nothing about who clocked in,
 * which is the entire purpose of the feature.
 *
 * Kept here rather than duplicated so the four cannot drift - the failure mode
 * of a fifth copy is another silent bypass nobody notices for months.
 */
class SelfieAttendance
{
    /**
     * Is a photo mandatory for the CURRENT user right now?
     *
     * Two independent conditions, both required:
     *  - this employee's attendance method is selfie-based (per-user, from
     *    attendance_configurations), and
     *  - the operator has switched enforcement on (platform-wide).
     */
    public static function isRequired(): bool
    {
        return isEnabledSelfieBaseAttendance() && PlatformSetting::requiresSelfie();
    }

    /**
     * Validation rules for the `selfie_image` field.
     *
     * Always present as a rule, so an oversized or non-image upload is rejected
     * cleanly whether or not enforcement is on - only `required` is conditional.
     *
     * @return array<int,string>
     */
    public static function rules(): array
    {
        return self::isRequired()
            ? ['required', 'image', 'max:5120']
            : ['nullable', 'image', 'max:5120'];
    }

    /**
     * Messages an employee sees, not field names.
     *
     * @return array<string,string>
     */
    public static function messages(string $action = 'check in'): array
    {
        return [
            'selfie_image.required' => "A photo is required to {$action}. "
                .'Please allow camera access, or update the app if the camera does not open.',
            'selfie_image.image' => 'The photo must be an image file.',
            'selfie_image.max' => 'The photo is too large.',
        ];
    }
}
