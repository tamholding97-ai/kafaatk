<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells an employee what happened to their request.
 *
 * Before this, approving a leave request notified nobody by any channel: the
 * status changed, a line was appended to an `action_log` JSON blob, and the
 * employee found out by reopening the app and re-reading the list. Meanwhile the
 * app told them "You will receive a notification once your request is reviewed".
 *
 * A trait rather than five copies of the same block. Three decisions have to be
 * made identically everywhere, and getting any of them wrong in one place is
 * exactly the kind of inconsistency nobody notices for months:
 *
 *  - Never notify someone about their own action.
 *  - Always set BOTH redirect URLs. `mobile_redirect_url` exists in the schema
 *    and is already broadcast, but no caller had ever populated it, so a
 *    notification could not deep-link into the app.
 *  - Never let a notification failure break the thing being notified about. An
 *    approval that rolls back because the notification table was locked is far
 *    worse than an approval nobody hears about.
 */
trait NotifiesDecisions
{
    /**
     * @param  int|string|array<int>|null  $receiver  user id(s) to notify
     */
    protected function notifyDecision(
        int|string|array|null $receiver,
        string $title,
        string $message,
        ?string $webUrl = null,
        ?string $mobileUrl = null,
    ): void {
        try {
            if (blank($receiver)) {
                return;
            }

            /*
             * Don't tell someone what they just did.
             *
             * A manager approving their own leave, or an HR user recording their
             * own resignation, would otherwise get a notification announcing the
             * decision they had personally just made one second earlier.
             */
            $actorId = Auth::id();

            $receivers = array_values(array_filter(
                (array) $receiver,
                fn ($id) => filled($id) && (int) $id !== (int) $actorId
            ));

            if ($receivers === []) {
                return;
            }

            notification()->send([
                'receiver' => count($receivers) === 1 ? $receivers[0] : $receivers,
                'title' => $title,
                'message' => $message,
                'web_redirect_url' => $webUrl,
                'mobile_redirect_url' => $mobileUrl,
            ]);
        } catch (Throwable $e) {
            // notification()->send() already swallows its own errors; this
            // covers route() helpers and model reads in the caller's arguments.
            Log::error('Decision notification failed: '.$e->getMessage(), [
                'title' => $title,
            ]);
        }
    }

    /**
     * Announce something to whole departments, or to everyone.
     *
     * Notices, holidays, bulletins. Separate from notifyDecision() because the
     * addressing is different in kind: there is no single recipient to compare
     * against the actor, and the recipient set is resolved in the database
     * rather than passed in - NotificationService chunks it, so this stays safe
     * on a workspace with thousands of employees.
     *
     * An empty department list means EVERYONE, which is how the product's own
     * forms behave when no department is picked.
     *
     * @param  array<int>  $departmentIds  empty = the whole workspace
     */
    protected function notifyBroadcast(
        array $departmentIds,
        string $title,
        string $message,
        ?string $webUrl = null,
        ?string $mobileUrl = null,
    ): void {
        try {
            $payload = [
                'title' => $title,
                'message' => $message,
                'web_redirect_url' => $webUrl,
                'mobile_redirect_url' => $mobileUrl,
            ];

            if (filled($departmentIds)) {
                $payload['department_ids'] = $departmentIds;
            } else {
                // Explicit, never implied - see NotificationService, where a
                // missing recipient returns rather than notifying the company.
                $payload['all_users'] = true;
            }

            notification()->send($payload);
        } catch (Throwable $e) {
            Log::error('Broadcast notification failed: '.$e->getMessage(), ['title' => $title]);
        }
    }

    /**
     * A neutral one-line summary for a status change.
     *
     * Deliberately plain. This string is what appears on a phone lock screen,
     * where a notification about a termination or a rejected request is read by
     * whoever is standing nearby - so it names the record and the outcome
     * without editorialising.
     */
    protected function decisionMessage(string $subject, string $status): string
    {
        $verb = match (strtolower($status)) {
            'approved' => 'approved',
            'rejected', 'declined' => 'not approved',
            'referred' => 'referred for further review',
            'cancelled', 'canceled' => 'cancelled',
            default => strtolower($status),
        };

        return 'Your '.$subject.' has been '.$verb.'.';
    }
}
