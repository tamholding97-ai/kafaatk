<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\EmployeeDirectoryRepository;
use Illuminate\Http\Request;
use Modules\ApiVersion1\Http\Resources\EmployeeDirectoryResource;

class EmployeeDirectoryController extends Controller
{
    public function __construct(
        protected EmployeeDirectoryRepository $repository,
    ) {}

    public function index(Request $request)
    {
        $request->merge(['limit' => 8]);

        $data = EmployeeDirectoryResource::collection($this->repository->getPaginateData($request));

        return successResponse('Employee Directories', $data);
    }
}
