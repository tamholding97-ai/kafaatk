<?php

namespace App\Repositories;

use App\Models\Department;
use App\Models\Holiday;
use Illuminate\Support\Facades\Auth;

class HolidayRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(
        protected Holiday $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where('title', 'like', '%'.$request->search.'%');
            })
            ->when($request->date, function ($query) use ($request) {
                $query->where('date', 'like', '%'.$request->date.'%');
            })
            ->paginate($request->limit ?? 10);
    }

    public function getAll()
    {
        return $this->model->all();
    }

    public function getDepartments()
    {
        return Department::select('id', 'title')->get();
    }

    public function store($data)
    {
        $user = Auth::user();

        $holiday = $this->model->create([
            'title' => $data['title'],
            'date' => $data['date'],
            'short_description' => $data['short_description'],
            'status' => $data['status'],
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        if (isset($data['departments'])) {
            $holiday->departments()->sync($data['departments']);
        }

        // No departments picked means it applies to everyone, which is how the
        // form behaves - so the notification follows the same rule.
        $this->notifyBroadcast(
            (array) ($data['departments'] ?? []),
            'Holiday: '.$holiday->title,
            $holiday->title.' on '.formatDate($holiday->date).'.',
            route('holiday.index'),
            'holiday',
        );

        return $holiday;
    }

    public function show($id)
    {
        return $this->model->with('departments')->find($id);
    }

    public function update($data, $id)
    {
        $holiday = $this->model->findOrFail($id);
        $user = Auth::user();

        $holiday->update([
            'title' => $data['title'],
            'date' => $data['date'],
            'short_description' => $data['short_description'],
            'status' => $data['status'],
            'updated_by' => $user->id,
        ]);

        if (isset($data['departments'])) {
            $holiday->departments()->sync($data['departments']);
        }

        return $holiday;
    }

    public function delete($id)
    {
        $holiday = $this->model->findOrFail($id);

        if ($holiday) {
            return $holiday->delete();
        }

        return false;
    }
}
