<?php

namespace Modules\Notification\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Notification\Services\NotificationService;

class NotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $receiver;

    protected $data;

    protected $channel_type;

    public function __construct($receiver, array $data, string $channel_type)
    {
        $this->receiver = $receiver;
        $this->data = $data;
        $this->channel_type = $channel_type;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(NotificationService $notificationService)
    {
        $notificationService->sendNotification($this->receiver, $this->data, $this->channel_type);
    }
}
