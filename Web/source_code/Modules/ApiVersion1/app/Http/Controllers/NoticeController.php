<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\NoticeRepository;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ApiVersion1\Transformers\NoticeResource;

class NoticeController extends Controller
{
    public function __construct(
        protected NoticeRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data = NoticeResource::collection($this->repository->getPaginateData($request));

        return successResponse('Notices', $data);
    }
}
