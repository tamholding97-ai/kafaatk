<?php

namespace App\Repositories\Leave;

use App\Models\Department;
use App\Models\Leave\LeaveAssign;
use App\Models\Leave\LeaveType;
use Illuminate\Support\Facades\Auth;

class LeaveAssignRepository
{
    use \App\Traits\NotifiesDecisions;

    public $model;

    protected $departmentModel;

    protected $leaveTypeModel;

    public function __construct(LeaveAssign $model, Department $departmentModel, LeaveType $leaveTypeModel)
    {
        $this->model = $model;
        $this->departmentModel = $departmentModel;
        $this->leaveTypeModel = $leaveTypeModel;
    }

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->when($request->type, function ($query) use ($request) {
                $query->where('type_id', $request->type);
            })
            ->when($request->department, function ($query) use ($request) {
                $query->where('department_id', $request->department);
            })
            ->with('department:id,title', 'type:id,name')
            ->paginate($request->limit ?? 10);
    }

    // Get Departments
    public function getDepartments()
    {
        return $this->departmentModel->where('status', 'active')
            ->select('id', 'title', 'status')
            ->get();
    }

    // Get Leave Types
    public function getLeaveTypes()
    {
        return $this->leaveTypeModel->where('status', 'active')
            ->select('id', 'name', 'status', 'is_paid', 'primary_assign')
            ->get();
    }

    // Store Promotion
    public function store($data)
    {
        $user = Auth::user();

        $data = [
            'type_id' => $data['type_id'],
            'days' => $data['days'],
            'status' => $data['status'],
            'department_id' => $data['department_id'],
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
        ];

        $assign = $this->model->create($data);

        /*
         * Addressed to the DEPARTMENT, because that is how leave is allocated
         * here - a leave_assign row carries department_id, not user_id. Passing
         * an empty department list would notify the whole workspace, so an
         * assignment with no department is deliberately left silent rather than
         * broadcast to everyone.
         */
        if (filled($data['department_id'])) {
            $this->notifyBroadcast(
                [$data['department_id']],
                'Your leave balance has been updated',
                'You have been allocated '.$data['days'].' day(s) of leave.',
                route('leave.assign.index'),
                'leave_balance',
            );
        }

        return $assign;
    }

    // show
    public function show($id)
    {
        return $this->model->find($id);
    }

    public function update($data, $leaveType)
    {
        $user = Auth::user();
        $data = [
            'type_id' => $data['type_id'],
            'days' => $data['days'],
            'status' => $data['status'],
            'department_id' => $data['department_id'],
            'updated_by' => $user->id,
        ];

        $updated = $leaveType->update($data);

        if (filled($data['department_id'])) {
            $this->notifyBroadcast(
                [$data['department_id']],
                'Your leave balance has changed',
                'Your leave allocation is now '.$data['days'].' day(s).',
                route('leave.assign.index'),
                'leave_balance',
            );
        }

        return $updated;
    }

    public function delete($leave)
    {
        if ($leave) {
            return $leave->delete();
        }

        return false;
    }
}
