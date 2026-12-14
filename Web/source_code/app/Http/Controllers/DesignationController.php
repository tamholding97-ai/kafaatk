<?php

namespace App\Http\Controllers;

use App\Http\Requests\DesignationRequest;
use App\Repositories\DesignationRepository;
use Exception;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    public function __construct(
        protected DesignationRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Designations');
        $data['formTitle'] = _trans('common.Add New Designation');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Designation');
            $data['designation'] = $this->repository->show($request->id);
        }

        return view('designation.index')->with($data);
    }

    public function store(DesignationRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('designation.index')->with('success', 'Designation created successfully');
        } catch (Exception $th) {
            return catchHandler($th);
        }
    }

    public function update(DesignationRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('designation.index')->with('success', _trans('common.Designation updated successfully'));
        } catch (Exception $th) {
            return catchHandler($th);
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('designation.index')->with('success', _trans('common.Designation deleted successfully'));
        } catch (Exception $th) {
            return catchHandler($th);
        }
    }
}
