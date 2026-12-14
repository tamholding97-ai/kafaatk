<?php

namespace App\Support;

/**
 * Groups the ~20 notification types into the handful a person would actually
 * want to switch on and off.
 *
 * The deep-link token already carried on every notification
 * (`mobile_redirect_url`) is the event type. Exposing all twenty as individual
 * switches would be a settings screen nobody reads; five groups is something a
 * person can hold in their head.
 *
 * Deliberately ONE place. The server decides whether to push, the app renders
 * the switches, and both need the same grouping - two copies would drift and
 * the symptom would be a switch that appears to do nothing.
 */
class NotificationCategories
{
    /** Group => the mobile_redirect_url tokens it covers. */
    public const GROUPS = [
        'approvals' => [
            'leave_request', 'expense_claim', 'promotion',
            'resignation', 'termination', 'document',
        ],
        'announcements' => [
            'notice', 'bulletin', 'holiday',
        ],
        'attendance' => [
            'attendance', 'duty_schedule',
        ],
        'records' => [
            'performance', 'leave_balance', 'award', 'account',
        ],
        'support' => [
            'support_ticket', 'appointment',
        ],
    ];

    /**
     * Which group a notification belongs to.
     *
     * An unknown or absent token maps to null, and a null group is never muted -
     * a new notification type that nobody has categorised yet must still get
     * through. Silently swallowing it would be the worse failure.
     */
    public static function groupFor(?string $token): ?string
    {
        if (blank($token)) {
            return null;
        }

        foreach (self::GROUPS as $group => $tokens) {
            if (in_array($token, $tokens, true)) {
                return $group;
            }
        }

        return null;
    }

    public static function names(): array
    {
        return array_keys(self::GROUPS);
    }
}
