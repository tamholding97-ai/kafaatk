<?php

namespace Modules\ApiVersion1\Http\Resources;

class AwardResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'award_type' => $this->type->name,
            'date' => $this->date,
            'description' => $this->description,
            'status' => $this->status,
            'badge' => getFilePath($this->type->badge),
        ];
    }
}
