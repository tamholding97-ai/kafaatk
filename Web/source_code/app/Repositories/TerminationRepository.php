<?php

namespace App\Repositories;

use App\Models\Termination;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TerminationRepository
{
    use \App\Traits\NotifiesDecisions;

    protected $model;

    protected $userModel;

    public function __construct(Termination $model, User $user)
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

    public function terminationTypes()
    {
        return $this->model->getTypes();
    }

    public function store($payload)
    {
        $user = Auth::user();
        $data = [
            'employee_id' => $payload['employee_id'],
            'reason' => $payload['reason'],
            'type' => $payload['type'],
            'notice_date' => $payload['notice_date'],
            'date' => $payload['date'],
            'status' => 'approved',
            'created_by' => $user->id,
        ];

        $termination = $this->model->create($data);

        /*
         * The employee is notified, at the owner's explicit instruction, after
         * I raised that a lock-screen push is a harsh way to learn this.
         *
         * The body therefore names the record and asks them to speak to HR - it
         * does NOT state the outcome, because a notification body is displayed
         * on a locked screen to whoever is looking at it. The manager who filed
         * it is notified separately with the same restraint.
         */
        $this->notifyDecision(
            $data['employee_id'],
            'An update to your employment record',
            'There is an update to your employment record. Please speak to HR.',
            route('termination.index'),
            'termination',
        );

        $this->notifyDecision(
            $data['created_by'] ?? null,
            'Termination recorded',
            'The termination record has been created, effective '.formatDate($data['date']).'.',
            route('termination.index'),
            'termination',
        );

        return $termination;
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
            'type' => $payload['type'],
            'notice_date' => $payload['notice_date'],
            'date' => $payload['date'],
            'status' => 'approved',
            'updated_by' => $user->id,
        ];

        $updated = $promotion->update($data);

        $this->notifyDecision(
            $data['employee_id'],
            'An update to your employment record',
            'There is an update to your employment record. Please speak to HR.',
            route('termination.index'),
            'termination',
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
