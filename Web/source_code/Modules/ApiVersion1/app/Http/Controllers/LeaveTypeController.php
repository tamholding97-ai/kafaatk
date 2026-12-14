<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\Leave\LeaveRequestRepository;
use App\Repositories\Leave\LeaveTypeRepository;
use Illuminate\Routing\Controller;

class LeaveTypeController extends Controller
{
    public function __construct(
        protected LeaveTypeRepository $repository,
        protected LeaveRequestRepository $leaveRequestRepository
    ) {}

    public function index()
    {
        return view('apiversion1::index');
    }

    public function list()
    {
        $data = $this->repository->getAll();

        return successResponse('Leave Type List', $data);
    }
}
