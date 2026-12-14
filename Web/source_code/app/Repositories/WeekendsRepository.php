<?php

namespace App\Repositories;

use App\Models\Attendance\Weekend;

class WeekendsRepository
{
    public function __construct(
        protected Weekend $model

    ) {}

    public function index($request)
    {
        $query = $this->model->query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        return $query->get();
    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function update($request, $id)
    {
        $model = $this->model->find($id);
        $model->is_weekend = $request['is_weekend'];
        $model->save();

        return $model;
    }
}
