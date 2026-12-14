<?php

namespace Modules\ApiVersion1\Http\Resources;

class NoticeResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date,
            'expire_date' => $this->expire_date,
            'attachment' => @getFilePath($this->attachment),
            'signature' => @getFilePath($this->signature),
            'description' => $this->description,
            'status' => $this->status,
            'created_by' => @$this->createdBy->name,
        ];
    }
}
