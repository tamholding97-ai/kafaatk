<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveAssignRequest;
use App\Models\Leave\LeaveAssign;
use App\Repositories\Leave\LeaveAssignRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LeaveAssignController extends Controller
{
    public function __construct(
        protected LeaveAssignRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Assign Leave');
        $data['formTitle'] = _trans('common.Assign Leave');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['departments'] = $this->repository->getDepartments();
        $data['leaveTypes'] = $this->repository->getLeaveTypes();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Leave Assign');
            $data['leave'] = $this->repository->show($request->id);
        }

        return view('leave.assign.index')->with($data);
    }

    public function store(LeaveAssignRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('leave.assign.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function update(LeaveAssignRequest $request, LeaveAssign $leaveAssign)
    {
        try {
            $this->repository->update($request->validated(), $leaveAssign);

            return redirect()->route('leave.assign.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function destroy(LeaveAssign $leaveAssign)
    {
        try {
            $this->repository->delete($leaveAssign);

            return redirect()->route('leave.assign.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
