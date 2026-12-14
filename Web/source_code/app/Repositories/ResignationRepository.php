<?php

namespace App\Repositories;

use App\Models\Resignation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ResignationRepository
{
    use \App\Traits\NotifiesDecisions;

    protected $model;

    protected $userModel;

    public function __construct(Resignation $model, User $user)
    {
        $this->model = $model;
        $this->userModel = $user;
    }

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->with('employee', 'employee.department:id,title')
            ->select($fields)->latest('id')
            ->when($request->employee_id, function ($query, $employee_id) {
                $query->where('employee_id', $employee_id);
            })
            ->when($request->date, function ($query, $date) {
                $query->whereDate('date', $date)
                    ->orWhereDate('notice_date', $date);
            })
            ->paginate($request->limit ?? 10);
    }

    public function employees()
    {
        return $this->userModel->where('role_id', '!=', 1)->isActive()->companyBranchFilter()->get();
    }

    // Store Promotion
    public function store($payload)
    {
        $user = Auth::user();
        $data = [
            'employee_id' => $payload['employee_id'],
            'reason' => $payload['reason'],
            'notice_date' => $payload['notice_date'],
            'date' => $payload['date'],
            'status' => 'approved',
            'created_by' => $user->id,
        ];

        $resignation = $this->model->create($data);

        $this->notifyDecision(
            $data['employee_id'],
            'Your resignation has been recorded',
            'Your resignation has been recorded with a leaving date of '.formatDate($data['date']).'.',
            route('resignation.index'),
            'resignation',
        );

        return $resignation;
    }

    // show
    public function show($id)
    {
        return $this->model->with('employee:id,name,department_id', 'employee.department:id,title')
            ->find($id);
    }

    public function update($payload, $promotion)
    {
        $user = Auth::user();
        $data = [
            'employee_id' => $payload['employee_id'],
            'reason' => $payload['reason'],
            'notice_date' => $payload['notice_date'],
            'date' => $payload['date'],
            'status' => 'approved',
            'updated_by' => $user->id,
        ];

        $updated = $promotion->update($data);

        $this->notifyDecision(
            $data['employee_id'],
            'Your resignation record was updated',
            'Your resignation record has been updated. Leaving date: '.formatDate($data['date']).'.',
            route('resignation.index'),
            'resignation',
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
