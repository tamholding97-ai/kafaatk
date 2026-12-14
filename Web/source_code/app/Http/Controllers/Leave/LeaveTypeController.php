<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveTypeRequest;
use App\Models\Leave\LeaveType;
use App\Repositories\Leave\LeaveTypeRepository;
use App\Traits\LogAttendance;
use Exception;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    use LogAttendance;

    /**
     * Create a new controller instance.
     *
     * @param  LeaveTypeRepository  $repository  The leave type repository instance
     */
    public function __construct(
        protected LeaveTypeRepository $repository
    ) {}

    /**
     * Display a listing of leave types.
     *
     * @param  Request  $request  The HTTP request instance
     * @return \Illuminate\View\View Returns the index view with leave types data
     *
     * @throws \Exception When there is an error retrieving the data
     */
    public function index(Request $request)
    {
        $data['title'] = _trans('common.Leave Type');
        $data['formTitle'] = _trans('common.Add New Leave Type');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Leave Type');
            $data['leave'] = $this->repository->show($request->id);
        }

        return view('leave.type.index')->with($data);
    }

    /**
     * Store a newly created leave type.
     *
     * @param  LeaveTypeRequest  $request  The validated request instance
     * @return \Illuminate\Http\RedirectResponse Redirects to index with success message
     *
     * @throws \Exception When there is an error storing the leave type
     */
    public function store(LeaveTypeRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('leave.type.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    /**
     * Update the specified leave type.
     *
     * @param  LeaveTypeRequest  $request  The validated request instance
     * @param  LeaveType  $leaveType  The leave type model instance
     * @return \Illuminate\Http\RedirectResponse Redirects to index with success message
     *
     * @throws \Exception When there is an error updating the leave type
     */
    public function update(LeaveTypeRequest $request, LeaveType $leaveType)
    {
        try {
            $this->repository->update($request->validated(), $leaveType);

            return redirect()->route('leave.type.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    /**
     * Delete the specified leave type.
     *
     * @param  LeaveType  $leaveType  The leave type model instance to delete
     * @return \Illuminate\Http\RedirectResponse Redirects with success or error message
     *
     * @throws \Exception When there is an error deleting the leave type
     */
    public function destroy(LeaveType $leaveType)
    {
        try {
            if ($leaveType->name == 'Unpaid Leave') {
                return redirect()->back()->with('error', _trans('common.This leave type can not be deleted'));
            }

            $this->repository->delete($leaveType);

            return redirect()->route('leave.type.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
