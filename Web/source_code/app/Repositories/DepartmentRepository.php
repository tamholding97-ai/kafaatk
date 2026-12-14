<?php

namespace App\Repositories;

use App\Models\Department;

class DepartmentRepository
{
    public function __construct(
        protected Department $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('title', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->paginate($request->limit ?? 10);
    }

    public function getAll()
    {
        return $this->model->get();
    }

    public function getActiveAll()
    {
        return $this->model->select('id', 'title')->active()->get();
    }

    public function store($payload)
    {
        return $this->model->create($payload);
    }

    public function show($id)
    {
        return $this->model->find($id);
    }

    public function update($payload, $id): bool
    {
        $department = $this->model->find($id);

        return $department->update($payload);
    }

    public function destroy($id)
    {
        $department = $this->model->find($id);

        return $department->delete();
    }
}
