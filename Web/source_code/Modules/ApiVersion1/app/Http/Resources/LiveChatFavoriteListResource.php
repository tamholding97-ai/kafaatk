<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveChatFavoriteListResource extends JsonResource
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
            'user_id' => $this->user_id,
            'favorite_id' => $this->favorite_id,
            'created_at' => formatDate($this->created_at),
            'user' => new LiveChatUserResource($this->user),
        ];
    }
}
