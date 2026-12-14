<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Requests\Leave\LeaveApplyRequest;
use App\Repositories\Leave\LeaveRequestRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ApiVersion1\Http\Resources\LeaveRequestHistoryResource;

class LeaveRequestController extends Controller
{
    public function __construct(protected LeaveRequestRepository $repository) {}

    public function index(Request $request)
    {
        $data = $this->repository->getPaginateData($request);

        return successResponse('Leave requests', $data);
    }

    public function requesthistory(Request $request)
    {
        $data = LeaveRequestHistoryResource::collection($this->repository->getLogData($request));
        $data['status'] = $this->repository->getStatus();
        $data['leaveSummary'] = $this->repository->getLeaveSummary();

        return successResponse('Leave request history', $data);
    }

    public function requestDetails($id)
    {
        $leaveRequest = $this->repository->getById($id);
        $data['leave'] = $leaveRequest;
        $data['leaveSummary'] = $this->repository->getLeaveSummary($leaveRequest->user_id);
        $data['status'] = $this->repository->getStatus();

        return successResponse('Leave request details', $data);
    }

    public function store(LeaveApplyRequest $request)
    {
        try {
            $request->merge(['user_id' => auth()->id()]);
            $this->repository->store($request);

            return successResponse('Leave request created successfully');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
