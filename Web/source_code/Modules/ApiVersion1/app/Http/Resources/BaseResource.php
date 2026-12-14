<?php

namespace Modules\ApiVersion1\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;

class BaseResource extends JsonResource
{
    public static function collection($resource)
    {
        if ($resource instanceof AbstractPaginator) {
            $transformed = $resource->getCollection()
                ->mapInto(static::class)
                ->map
                ->toArray(request());

            return collect([
                'items' => $transformed,
                'paginate' => [
                    'current_page' => $resource->currentPage(),
                    'last_page' => $resource->lastPage(),
                    'per_page' => $resource->perPage(),
                    'total_items' => $resource->total(),
                    'total_pages' => $resource->lastPage(),
                ],
            ]);
        }

        return parent::collection($resource);
    }

    public function toArray($request)
    {
        return parent::toArray($request);
    }
}
