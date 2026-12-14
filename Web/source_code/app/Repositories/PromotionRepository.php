<?php

namespace App\Repositories;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PromotionRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(protected Promotion $model, protected User $userModel, protected Designation $designationModel, protected Department $departmentModel) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->with('employee', 'employee.department:id,title', 'fromPromotion', 'toPromotion')
            ->select($fields)->latest('id')
            ->when($request->employee_id, function ($query, $employee_id) {
                $query->where('employee_id', $employee_id);
            })
            ->when($request->department_id, function ($query, $department_id) {
                $query->whereHas('employee', function ($q) use ($department_id) {
                    $q->where('department_id', $department_id);
                });
            })
            ->when($request->date, function ($query, $date) {
                $query->whereDate('date', $date);
            })
            ->paginate($request->limit ?? 10);
    }

    public function employees()
    {
        return $this->userModel->with('designation:id,title')->where('role_id', '!=', 1)->isActive()->companyBranchFilter()->get();
    }

    public function designation()
    {
        return $this->designationModel->where('status', 'active')->get();
    }

    public function department()
    {
        return $this->departmentModel->where('status', 'active')->get();
    }

    public function employeeDesignation($employee_id)
    {
        if (! $employee_id) {
            return [];
        }

        $user = $this->userModel->select('id', 'designation_id')->find($employee_id);
        $designation = $this->designationModel->select('id', 'title')->find($user->designation_id);

        return $designation ?? [];
    }

    // Store Promotion
    public function store($payload)
    {
        $user = Auth::user();
        $data = [
            'employee_id' => $payload['employee_id'],
            'promotion_from_id' => $payload['promotion_from_id'],
            'promotion_to_id' => $payload['promotion_to_id'],
            'date' => $payload['date'],
            'status' => 'approved',
            'created_by' => $user->id,
            'type' => $payload['type'],
        ];

        $promotion = $this->model->create($data);

        $this->notifyDecision(
            $data['employee_id'],
            'You have been promoted',
            'Your promotion has been recorded, effective '.formatDate($data['date']).'.',
            route('promotion.index'),
            'promotion',
        );

        return $promotion;
    }

    // show
    public function show($id)
    {
        return $this->model->with('employee:id,name,department_id', 'employee.department:id,title', 'fromPromotion', 'toPromotion')
            ->find($id);
    }

    public function update($payload, $promotion)
    {
        $user = Auth::user();
        $data = [
            'employee_id' => $payload['employee_id'],
            'promotion_from_id' => $payload['promotion_from_id'],
            'promotion_to_id' => $payload['promotion_to_id'],
            'date' => $payload['date'],
            'status' => 'approved',
            'updated_by' => $user->id,
            'type' => $payload['type'],
        ];

        $updated = $promotion->update($data);

        $this->notifyDecision(
            $data['employee_id'],
            'Your promotion record was updated',
            'Your promotion record has been updated, effective '.formatDate($data['date']).'.',
            route('promotion.index'),
            'promotion',
        );

        return $updated;
    }

    public function delete($promotion)
    {
        if ($promotion) {
            return $promotion->delete();
        }

        return false;
    }
}
