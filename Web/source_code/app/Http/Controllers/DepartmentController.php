<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Repositories\DepartmentRepository;
use Exception;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct(
        protected DepartmentRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Departments');
        $data['formTitle'] = _trans('common.Add New Department');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Department');
            $data['department'] = $this->repository->show($request->id);
        }

        return view('department.index')->with($data);
    }

    public function store(DepartmentRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('department.index')->with('success', 'Department created successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function update(DepartmentRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), id: $id);

            return redirect()->route('department.index')->with('success', _trans('common.Department updated successfully'));
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('department.index')->with('success', _trans('common.Department deleted successfully'));
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
