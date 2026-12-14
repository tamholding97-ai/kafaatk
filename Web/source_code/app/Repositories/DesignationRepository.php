<?php

namespace App\Repositories;

use App\Models\Designation;

class DesignationRepository
{
    public function __construct(protected Designation $model) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model::select($fields)->latest('id')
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

    public function getActiveAll()
    {
        return $this->model->select('id', 'title')->where('status', 'active')->get();
    }

    public function store($payload)
    {
        return $this->model->create($payload);
    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function update($payload, $id): bool
    {
        $designation = $this->model->find($id);

        return $designation->update($payload);
    }

    public function destroy($id)
    {
        $designation = $this->model->find($id);

        return $designation->delete();
    }
}
