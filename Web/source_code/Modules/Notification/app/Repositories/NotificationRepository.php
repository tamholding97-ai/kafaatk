<?php

namespace Modules\Notification\Repositories;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Notification\Models\Notification;

class NotificationRepository
{
    public function __construct(
        protected Notification $model
    ) {}

    public function getPaginateData(Request $request)
    {
        return $this->model->latest('id')
            ->where('receiver_id', Auth::id())
            ->when($request->search, function ($query) use ($request) {
                $query->whereFullText(['title', 'message'], $request->search);
            })
            ->paginate($request->limit ?? 15);
    }

    public function logs()
    {
        $notifications = $this->model
            ->where('receiver_id', Auth::id())
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN is_seen = 0 THEN 1 ELSE 0 END) as total_unread,
                SUM(CASE WHEN is_seen = 1 THEN 1 ELSE 0 END) as total_read
            ')->first();

        return [
            'total' => (int) ($notifications->total ?? 0),
            'total_unread' => (int) ($notifications->total_unread ?? 0),
            'total_read' => (int) ($notifications->total_read ?? 0),
        ];
    }

    public function getById($id)
    {
        return $this->model->findOrFail($id);
    }

    public function read(Notification $notification)
    {
        if ($notification && ! $notification->is_seen) {
            $notification->update([
                'is_seen' => 1,
                'seen_at' => now(),
            ]);

            return $notification;
        }

        return null;
    }
}
