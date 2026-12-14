<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveApplyRequest;
use App\Models\Leave\LeaveRequest;
use App\Repositories\Leave\LeaveRequestRepository;
use App\Repositories\RoleRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    public function __construct(
        protected LeaveRequestRepository $repository,
        protected RoleRepository $role
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Leave Requests');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['status'] = $this->repository->getStatus();

        return view('leave.request.index')->with($data);
    }

    public function create()
    {
        try {
            $data['title'] = _trans('common.Leave Request');
            $data['leaveTypes'] = $this->repository->getLeaveSummary();
            $data['leaveSummary'] = $this->repository->getLeaveSummary();
            $data['assign'] = $this->repository->getUsers(true);

            if (count($data['leaveSummary']) == 0) {
                return redirect()->route('leave.request.index')->with('error', _trans('common.You are not assigned to any leave'));
            }

            return view('leave.request.create')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function store(LeaveApplyRequest $request)
    {
        try {
            $this->repository->store($request);

            return redirect()->route('leave.request.leaveLog')->with('success', 'Leave request created successfully');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function action(LeaveRequest $leaveRequest)
    {
        try {
            $data['title'] = _trans('common.Leave Request');
            $data['leaveSummary'] = $this->repository->getLeaveSummary($leaveRequest->user_id, 'Unpaid Leave');
            $data['substitute'] = $this->repository->getUsers(false, true, $leaveRequest->user_id);
            $data['referTo'] = $this->repository->getUsers(true);
            $data['model'] = $leaveRequest;
            $data['status'] = $this->repository->getStatus();
            $data['otherApplications'] = $this->repository->getOtherApplications($leaveRequest);

            return view('leave.request.action')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(LeaveApplyRequest $request, LeaveRequest $leaveRequest)
    {
        try {
            $this->repository->update($request, $leaveRequest);

            return redirect()->route('leave.request.index')->with('success', _trans('common.Action Applied Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function view(LeaveRequest $leaveRequest)
    {
        try {
            $data['title'] = _trans('common.Leave Request');
            $data['leaveSummary'] = $this->repository->getLeaveSummary($leaveRequest->user_id);
            $data['model'] = $leaveRequest;
            $data['status'] = $this->repository->getStatus();

            return view('leave.request.view')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function leaveLog(Request $request)
    {
        try {
            if (Auth::user()->branch_id !== getBranchId()) {
                throwException(_trans('common.You can\'t view leave requests from another branch.'));
            }

            $data['title'] = _trans('common.Leave Requests');
            $data['collection'] = $this->repository->getLogData($request);
            $data['status'] = $this->repository->getStatus();
            $data['leaveSummary'] = $this->repository->getLeaveSummary(null, 'Unpaid Leave');

            return view('leave.request.request-log')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function destroy(LeaveRequest $leaveRequest)
    {
        try {
            $this->repository->delete($leaveRequest);

            return redirect()->back()->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
