<?php

namespace Modules\ApiVersion1\Http\Resources;

class NotificationResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => trim(strip_tags($this->message)),
            'is_seen' => $this->is_seen,
            'created_at' => formatDate($this->created_at, 'humanDiff'),
        ];
    }
}
