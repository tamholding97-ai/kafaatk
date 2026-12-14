<?php

namespace Modules\EmployeeRewards\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use Modules\EmployeeRewards\Http\Requests\AwardTypeRequest;
use Modules\EmployeeRewards\Repositories\AwardTypeRepository;

class AwardTypeController extends Controller
{
    public function __construct(
        protected AwardTypeRepository $repository
    ) {}

    public function index(Request $request)
    {
        try {
            $data['title'] = _trans('common.Reward Types');
            $data['formTitle'] = _trans('common.Add New Reward Type');
            $data['class'] = 'award_type_table_class';
            $data['collection'] = $this->repository->getPaginateData($request);

            if ($request->filled('id')) {
                $data['formTitle'] = _trans('common.Edit Reward Type');
                $data['award_type'] = $this->repository->show($request->id);
            }

            return view('employeerewards::award-type.index')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function store(AwardTypeRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('award_type.index')->with('success', _trans('common.Award Type Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(AwardTypeRequest $request, $id)
    {
        try {
            $this->repository->update($id, $request->validated());

            return redirect()->route('award_type.index')->with('success', _trans('common.Award Type Updated Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->delete($id);

            return redirect()->route('award_type.index')->with('success', _trans('common.Award Type Deleted Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
