<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Repositories\BranchRepository;
use Exception;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(
        protected BranchRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Branches');
        $data['formTitle'] = _trans('common.Add New Branch');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['data'] = $this->repository->show($request->id);
            $data['formTitle'] = $data['data'] ? 'Edit '.$data['data']->name.' '._trans('common.Branch') : _trans('common.Edit Branch');
        }

        return view('branches.index')->with($data);
    }

    public function store(BranchRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->back()->with('success', _trans('common.Branch created successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(BranchRequest $request, $id)
    {
        try {
            $this->repository->update($id, $request->validated());

            return redirect()->route('branches.index')->with('success', _trans('common.Branch updated successfully'));

        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('branches.index')->with('success', _trans('common.Branch deleted successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function changeBranch($id)
    {
        try {
            session(['session_branch_id' => $id]);

            return redirect()->back()->with('success', _trans('common.Branch switched successfully'));
        } catch (Exception $th) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
