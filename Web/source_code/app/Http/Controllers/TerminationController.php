<?php

namespace App\Http\Controllers;

use App\Http\Requests\TerminationRequest;
use App\Models\Termination;
use App\Repositories\TerminationRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use function redirect;
use function view;

class TerminationController extends Controller
{
    public function __construct(
        protected TerminationRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.termination');
        $data['formTitle'] = _trans('common.Add New Termination');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['employees'] = $this->repository->employees();
        $data['termination_types'] = $this->repository->terminationTypes();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Termination');
            $data['termination'] = $this->repository->show($request->id);
        }

        return view('termination.index')->with($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TerminationRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('termination.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TerminationRequest $request, Termination $termination)
    {
        try {
            $this->repository->update($request->validated(), $termination);

            return redirect()->route('termination.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Termination $termination)
    {
        try {
            $this->repository->delete($termination);

            return redirect()->route('termination.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
