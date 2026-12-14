<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TodayActivity implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct() {}

    /**
     * PrivateChannel, and tenant-scoped.
     *
     * Was the public, fleet-global channel `activities`, so every check-in in
     * any company was broadcast to every other company's dashboard on a shared
     * Pusher app - with no authorization of any kind.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('tenant.'.tenant('id').'.activities');
    }

    public function broadcastAs(): string
    {
        return 'new-activity';
    }
}
