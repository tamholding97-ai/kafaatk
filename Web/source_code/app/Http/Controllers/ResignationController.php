<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResignationRequest;
use App\Models\Resignation;
use App\Repositories\ResignationRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use function redirect;
use function view;

class ResignationController extends Controller
{
    public function __construct(
        protected ResignationRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Resignation');
        $data['formTitle'] = _trans('common.Add New Resignation');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['employees'] = $this->repository->employees();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Resignation');
            $data['resignation'] = $this->repository->show($request->id);
        }

        return view('resignation.index')->with($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ResignationRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('resignation.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ResignationRequest $request, Resignation $resignation)
    {
        try {
            $this->repository->update($request->validated(), $resignation);

            return redirect()->route('resignation.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Resignation $resignation)
    {
        try {
            $this->repository->delete($resignation);

            return redirect()->route('resignation.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
