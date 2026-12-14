<?php

namespace App\Repositories\Leave;

use App\Models\Leave\LeaveType;
use Illuminate\Support\Facades\Auth;

class LeaveTypeRepository
{
    public function __construct(
        protected LeaveType $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->search.'%');
            })
            ->paginate($request->limit ?? 10);
    }

    public function getAll()
    {
        return $this->model->all();
    }

    // Store Promotion
    public function store($data)
    {
        $user = Auth::user();
        $data = [
            'name' => $data['name'],
            'status' => $data['status'],
            'is_paid' => 1,
            'primary_assign' => $data['primary_assign'],
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
            'gender' => $data['gender'],
        ];

        return $this->model->create($data);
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
            'name' => $data['name'],
            'status' => $data['status'],
            'primary_assign' => $data['primary_assign'],
            'updated_by' => $user->id,
            'gender' => $data['gender'],
        ];

        return $leaveType->update($data);
    }

    public function delete($leave)
    {
        if ($leave) {
            return $leave->delete();
        }

        return false;
    }
}
