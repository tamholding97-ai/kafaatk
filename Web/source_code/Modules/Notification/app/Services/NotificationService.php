<?php

namespace Modules\Notification\Services;

use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Events\NotificationEvent;
use Modules\Notification\Jobs\NotificationJob;
use Modules\Notification\Models\Notification;
use Throwable;

class NotificationService
{
    public function sendNotification($receiver, $data, $channel_type = 'personal')
    {
        $notification = Notification::create([
            'receiver_id' => $receiver['id'],
            'title' => ! blank($data['title']) ? $data['title'] : null,
            'message' => $data['message'],
            'web_redirect_url' => $data['web_redirect_url'] ?? null,
            'mobile_redirect_url' => $data['mobile_redirect_url'] ?? null,
            'extra_data' => isset($data['extra_data']) ? json_encode($data['extra_data']) : null,
            'is_seen' => false,
            'company_id' => $receiver['company_id'] ?? null,
            'branch_id' => $receiver['branch_id'] ?? null,
        ]);

        try {
            event(new NotificationEvent($notification));
        } catch (BroadcastException $e) {
            Log::warning('Broadcast failed: '.$e->getMessage());
        }

        $this->pushToDevices($receiver['id'], $notification);

        return $notification;
    }

    /**
     * Push this notification to the recipient's registered devices.
     *
     * THE single place push is sent. Every notification in the product flows
     * through sendNotification(), so hooking here lights up push for all of them
     * at once - approvals, notices, payslips, everything - rather than needing a
     * call added at each of the twenty-odd sites.
     *
     * ISOLATION, and this is the part that matters:
     *
     * The platform shares one Firebase project, so an FCM token is a bearer
     * capability to reach a handset - Google will deliver to any token presented
     * and has no notion of which workspace owns it. The guarantee is therefore
     * entirely in this query: tokens are read from `user_devices` in the CURRENT
     * TENANT'S database, scoped to the recipient. This code runs inside a queued
     * NotificationJob, which stancl's QueueTenancyBootstrapper re-initialises to
     * the originating tenant, so "current tenant" is the one that raised the
     * notification and never the worker's last one.
     *
     * Failure is swallowed. A dead FCM endpoint must not lose the in-app
     * notification that has already been written, nor fail the job and have the
     * whole thing retried - which would write the row a second time.
     */
    protected function pushToDevices(int|string|null $userId, $notification): void
    {
        if (blank($userId)) {
            return;
        }

        try {
            $sender = app(\App\Services\Push\FcmSender::class);

            $tokens = \Illuminate\Support\Facades\DB::table('user_devices')
                ->where('user_id', $userId)
                ->pluck('token')
                ->all();

            if ($tokens === []) {
                return;
            }

            /*
             * Has this employee muted the category this notification belongs to?
             *
             * Checked HERE, not on the device: filtering in the app would be too
             * late, because the handset has already buzzed. Checked AFTER the
             * in-app row is written, deliberately - muting push is not the same
             * as refusing the record, so a muted announcement still appears in
             * the app's notification list.
             *
             * An uncategorised notification is never muted; see
             * NotificationCategories::groupFor().
             */
            $group = \App\Support\NotificationCategories::groupFor(
                $notification->mobile_redirect_url ?? null
            );

            if ($group !== null && \Illuminate\Support\Facades\DB::table('notification_preferences')
                ->where('user_id', $userId)
                ->where('category', $group)
                ->exists()
            ) {
                return;   // opted out: a row exists only when switched OFF
            }

            $result = $sender->send(
                $tokens,
                (string) ($notification->title ?: 'Notification'),
                // The body shows on a lock screen; the stored message carries
                // HTML for the web feed, which must not leak into it.
                trim(strip_tags((string) $notification->message)),
                array_filter([
                    'notification_id' => (string) $notification->id,
                    'redirect' => (string) ($notification->mobile_redirect_url ?? ''),
                ]),
            );

            /*
             * Prune tokens FCM reported as dead - uninstalled apps and rotated
             * tokens. Without this they accumulate forever and every later send
             * wastes a request on each one.
             */
            if ($result['invalid'] !== []) {
                \Illuminate\Support\Facades\DB::table('user_devices')
                    ->whereIn('token', $result['invalid'])->delete();
            }
        } catch (Throwable $e) {
            Log::warning('Push notification failed: '.$e->getMessage());
        }
    }

    public function send(array $data): void
    {
        try {
            $receivers = [];
            $channel_type = 'personal';

            if (! empty($data['receiver'])) {

                if ($data['receiver'] instanceof User) {
                    $receivers[] = $data['receiver']->toArray();
                } else {
                    $receivers = array_merge(
                        $receivers,
                        User::whereIn('id', (array) $data['receiver'])->get()->toArray()
                    );
                }
                $channel_type = 'personal';

                foreach ($receivers as $receiver) {
                    NotificationJob::dispatch($receiver, $data, $channel_type);
                }

                return;
            }

            /*
             * Fan-out: a notice, a holiday, anything addressed to whole
             * departments or to everyone.
             *
             * CHUNKED, and deliberately not ->get()->toArray(). A notice on a
             * 2,000-employee workspace would otherwise hydrate every user row
             * into memory inside the web request before dispatching a single
             * job - which is how publishing a notice becomes a request timeout
             * and a half-delivered notification.
             *
             * The dispatch loop was already one queued job per recipient, so
             * only the SELECT needed fixing.
             */
            $query = null;

            if (! empty($data['department_ids'])) {
                $query = User::whereIn('department_id', (array) $data['department_ids']);
                $channel_type = 'department';
            } elseif (! empty($data['department_id'])) {
                $query = User::where('department_id', $data['department_id']);
                $channel_type = 'department';
            } elseif (! empty($data['all_users'])) {
                // Everyone in the workspace. Explicit flag rather than "no
                // recipient means everyone", so a bug that drops the receiver
                // cannot silently notify the entire company.
                $query = User::query();
                $channel_type = 'department';
            }

            if (! $query) {
                return;
            }

            $query->whereNull('deleted_at')
                ->select(['id', 'name', 'email', 'department_id'])
                ->chunkById(200, function ($chunk) use ($data, $channel_type) {
                    foreach ($chunk as $receiver) {
                        NotificationJob::dispatch($receiver->toArray(), $data, $channel_type);
                    }
                });
        } catch (Throwable $e) {
            Log::error('Notification send error: '.$e->getMessage());
        }
    }
}
