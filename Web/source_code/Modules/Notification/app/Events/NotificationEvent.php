<?php

namespace Modules\Notification\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Notification\Models\Notification;

class NotificationEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    /**
     * Get the channels the event should be broadcast on.
     *
     * @return array
     */
    /**
     * PrivateChannel, and tenant-scoped.
     *
     * Was `new Channel('user.'.$receiver_id)` - a public channel, which Pusher
     * does not authorize at all, so any browser could subscribe to another
     * user's notifications. Worse, with one Pusher app shared across tenants
     * and user ids restarting at 1 in every tenant database, `user.42` was the
     * same channel for every company. The tenant segment plus the callback in
     * routes/channels.php closes both holes.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel(
            'tenant.'.tenant('id').'.user.'.$this->notification->receiver_id
        );
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->notification->id,
            'title' => $this->notification->title,
            'message' => $this->notification->message,
            'created_at' => $this->notification->created_at->toDateTimeString(),
            'is_seen' => $this->notification->is_seen,
            'web_redirect_url' => $this->notification->web_redirect_url,
            'mobile_redirect_url' => $this->notification->mobile_redirect_url,
            'extra_data' => $this->notification->extra_data,
        ];
    }

    public function broadcastAs()
    {
        return 'notification.created';
    }
}
