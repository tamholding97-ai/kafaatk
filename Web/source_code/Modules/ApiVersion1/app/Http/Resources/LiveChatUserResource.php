<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Request;
use Modules\LiveChat\Facades\LiveChat;

class LiveChatUserResource extends BaseResource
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
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => getFilePath($this->avatar),
            'gender' => $this->gender,
            'department' => @$this->department->title,
            'designation' => @$this->designation->title,
            'employee_id' => $this->employee_id,
            'active_status' => $this->active_status,
            'favorite' => LiveChat::inFavorite($this->id),
            'last_message_time' => formatTime($this->last_message_time),
            'last_message' => ! blank($this->last_message) ? $this->last_message : '📎 Attachment',
            'unseen_messages' => $this->unseen_messages,
        ];
    }
}
