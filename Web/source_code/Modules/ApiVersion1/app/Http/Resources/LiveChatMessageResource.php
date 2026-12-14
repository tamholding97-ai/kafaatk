<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\LiveChat\Facades\LiveChat;

class LiveChatMessageResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'from_id' => $this->from_id,
            'to_id' => $this->to_id,
            'message' => $this->body,
            'attachment' => LiveChat::getMessageAttachment($this->attachment),
            'time_ago' => $this->created_at->diffForHumans(),
            'created_at' => $this->created_at->toIso8601String(),
            'is_sender' => ($this->from_id == Auth::user()->id),
            'seen' => $this->seen,
        ];
    }
}
