<?php

namespace App\Repositories;

use App\Models\Attendance\Weekend;
use App\Models\Branch;
use App\Models\Leave\LeaveType;

class BranchRepository
{
    public function __construct(

        protected Branch $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select($fields)
            ->latest('id')
            ->withCount('users') // total user count per branch
            ->with(['users' => function ($q) {
                $q->inRandomOrder()->limit(3); // get 3 random users per branch
            }])
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%')
                        ->orWhere('phone', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->paginate($request->limit ?? 10);
    }

    public function getAll()
    {
        return $this->model->query()
            ->select('id', 'name', 'email', 'phone')
            ->where('status', 'active') // active status
            ->get();
    }

    public function getActiveAll()
    {
        return $this->model->select('id', 'name')->where('status', 'active')->get();
    }

    public function store($request)
    {
        if (! empty($request['is_main']) && $request['is_main']) {
            $this->model::where('company_id', getCompanyId() ?? 1)
                ->update(['is_main' => false]);
        }

        $branch = new $this->model;
        $branch->name = $request['name'];
        $branch->email = $request['email'] ?? null;
        $branch->phone = $request['phone'] ?? null;
        $branch->address = $request['address'] ?? null;
        $branch->status = $request['status'] ?? 'active';
        $branch->is_main = $request['is_main'];
        $branch->company_id = getCompanyId() ?? 1;
        $branch->save();

        $weekdays = [
            'saturday',
            'sunday',
            'monday',
            'tuesday',
            'wednesday',
            'thursday',
            'friday',
        ];

        foreach ($weekdays as $day) {
            $isWeekend = 0;

            if ($day == 'friday') {
                $isWeekend = 1;
            }

            Weekend::create([
                'name' => $day,
                'is_weekend' => $isWeekend,
                'branch_id' => $branch->id,
            ]);
        }

        $leaveType = new LeaveType;
        $leaveType->status = 'active';
        $leaveType->name = 'Casual Leave';
        $leaveType->primary_assign = 15;
        $leaveType->branch_id = $branch->id;
        $leaveType->company_id = getCompanyId() ?? 1;
        $leaveType->save();

        return $branch;
    }

    public function update($id, $request)
    {
        $branch = $this->show($id);

        if (! empty($request['is_main']) && $request['is_main']) {
            $this->model::where('company_id', $branch->company_id)
                ->where('id', '!=', $branch->id)
                ->update(['is_main' => false]);
        }

        $branch->name = $request['name'];
        $branch->email = $request['email'] ?? null;
        $branch->phone = $request['phone'] ?? null;
        $branch->address = $request['address'] ?? null;
        $branch->status = $request['status'] ?? 'active';
        $branch->is_main = $request['is_main'] ?? false;
        $branch->save();

        return $branch;
    }

    public function show($id, $with = [])
    {
        return $this->model->with($with)->find($id);
    }

    public function destroy($id)
    {
        $branch = $this->model->findOrFail($id);

        if ($branch->users()->exists()) {
            throwException(_trans('common.Branch has assigned users and cannot be deleted.'));
        }

        return $branch->delete();
    }
}
